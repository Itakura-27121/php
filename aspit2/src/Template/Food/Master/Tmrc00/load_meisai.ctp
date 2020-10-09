<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmrc00Define;
use App\View\AspitFoodView;

/**
 * 「配送確認カレンダ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var string        $workUserType
 * @var string        $fcmode
 * @var bool          $isTenpo
 * @var array         $pageList
 * @var string        $pageCode
 * @var array         $rowList
 * @var array         $colList
 * @var array         $detailList
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 新規作成 by 吉村
 */
$pageCodeList = array_keys($pageList);
$dummyPagingData = new PagingItem();
$dummyPagingData->page = array_search($pageCode, $pageCodeList) + 1;
$dummyPagingData->maxpage = count($pageCodeList);
$monthList = array_reduce($colList, function ($carry, $date) {
    $month = $date['月'];
    if (!array_key_exists($month, $carry)) {
        $carry[$month] = 1;
    } else {
        $carry[$month]++;
    }
    return $carry;
}, []);
$targetRange = date_create_immutable($requestData['targetDate'])->format(DateTimeUtility::DATE_JP);
$targetRange .= '(' . DateTimeUtility::getWeekdayAbbr(date_create_immutable($requestData['targetDate'])) . ')';
$targetRange .= ' ～ ';
$targetRange .= date_create_immutable($requestData['targetDate'] . ' + 30 day')->format(DateTimeUtility::DATE_JP);
$targetRange .= '(' . DateTimeUtility::getWeekdayAbbr(date_create_immutable($requestData['targetDate'] . ' + 30 day')) . ')';
$pattern = $requestData['pattern'];
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => $requestData['createDateTime']]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('pattern', ['val' => $pattern]); ?>
<?= $this->AspitFood->hidden('targetDate', ['val' => $requestData['targetDate']]); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => $requestData['kigyo']]); ?>
<?= $this->AspitFood->hidden('kigyoName', ['val' => $requestData['kigyoName']]); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => $requestData['tenpo']]); ?>
<?= $this->AspitFood->hidden('tenpoName', ['val' => $requestData['tenpoName']]); ?>
<?= $this->AspitFood->hidden('shiiresaki', ['val' => $requestData['shiiresaki']]); ?>
<?= $this->AspitFood->hidden('shiiresakiName', ['val' => $requestData['shiiresakiName']]); ?>
<?= $this->AspitFood->hidden('pageUnit', ['val' => $requestData['pageUnit']]); ?>
<?= $this->AspitFood->formEnd(); ?>
<div id="pageInfoArea_loadMeisai" class="base-color-border">
    <?php
    $pageInfoListList = [['', '', '', '', '', ''], ['', '', '', '', '', ''], ['', '', '', '', '', '']];
    //・表示パターン
    $pageInfoListList[0][0] = '表示パターン';
    $pageInfoListList[0][1] = '：';
    $pageInfoListList[0][2] = Tmrc00Define::getPatternName($pattern);
    //・対象期間
    $pageInfoListList[1][0] = '対象期間';
    $pageInfoListList[1][1] = '：';
    $pageInfoListList[1][2] = $targetRange;
    //・企業
    if ($workUserType === UserType::SHIIRE) {
        $pageInfoListList[2][0] = '企業名';
        $pageInfoListList[2][1] = '：';
        $pageInfoListList[2][2] = $requestData['kigyoName'];
    } elseif ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER) {
        $pageInfoListList[0][3] = '企業名';
        $pageInfoListList[0][4] = '：';
        $pageInfoListList[0][5] = $requestData['kigyoName'];
    }
    //・店舗
    if ($workUserType === UserType::SHIIRE) {
        $pageInfoListList[2][3] = '店舗名';
        $pageInfoListList[2][4] = '：';
        $pageInfoListList[2][5] = $requestData['tenpoName'];
    } elseif (!$isTenpo) {
        $pageInfoListList[1][3] = '店舗名';
        $pageInfoListList[1][4] = '：';
        if ($requestData['pageUnit'] === Tmrc00Define::PAGE_UNIT_SHIIRE) {
            $pageInfoListList[1][5] = $requestData['tenpoName'];
        } else {
            if (count($pageList) === 1) {
                $tenpoName = '';
                foreach ($pageList as $value) {
                    $tenpoName = $value;
                }
                $pageInfoListList[1][5] = $this->AspitFood->hidden('loadMeisai_page', ['val' => $pageCode]) . $tenpoName;
            } else {
                $pageInfoListList[1][5] = $this->AspitFood->select('loadMeisai_page', $pageList, ['val' => $pageCode]);
            }
        }
    }
    //・表示単位
    if ($workUserType !== UserType::SHIIRE && !$isTenpo) {
        $pageInfoListList[2][0] = '表示単位';
        $pageInfoListList[2][1] = '：';
        $pageInfoListList[2][2] = Tmrc00Define::getPageUnitName($requestData['pageUnit']);
    }
    //・仕入先
    if ($workUserType !== UserType::SHIIRE) {
        if ($isTenpo) {
            $pageInfoListList[2][0] = '仕入先名';
            $pageInfoListList[2][1] = '：';
            $pageInfoListList[2][2] = $requestData['shiiresakiName'];
        } else {
            $pageInfoListList[2][3] = '仕入先名';
            $pageInfoListList[2][4] = '：';
            if ($requestData['pageUnit'] === Tmrc00Define::PAGE_UNIT_SHIIRE) {
                if (count($pageList) === 1) {
                    $shiiresakiName = '';
                    foreach ($pageList as $value) {
                        $shiiresakiName = $value;
                    }
                    $pageInfoListList[2][5] = $this->AspitFood->hidden('loadMeisai_page', ['val' => $pageCode]) . $shiiresakiName;
                } else {
                    $pageInfoListList[2][5] = $this->AspitFood->select('loadMeisai_page', $pageList, ['val' => $pageCode]);
                }
            } else {
                $pageInfoListList[2][5] = $requestData['shiiresakiName'];
            }
        }
    }
    ?>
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
<div id="paginationArea_loadMeisai" class="flexbox-flex-start">
    <?php if ($dummyPagingData->maxpage > 1): ?>
        <div id="previewAll_loadMeisai" class="preview-pdf-button text-button">全データ出力</div>
        <div id="previewPage_loadMeisai" class="preview-pdf-button text-button">選択データ出力</div>
    <?php else: ?>
        <div id="previewAll_loadMeisai" class="preview-pdf-button text-button">データ出力</div>
    <?php endif; ?>
    <?= $this->AspitPaginator->prev($dummyPagingData, 'loadMeisai_'); ?>
    <?= $this->AspitPaginator->next($dummyPagingData, 'loadMeisai_'); ?>
</div>
<div id="descriptionArea_loadMeisai" class="flexbox-flex-start">
    <div class="description-square setting-change"></div>
    <div>：<?= Tmrc00Define::getSettingChangeNameByPattern($pattern); ?></div>
    <?php if ($pattern === Tmrc00Define::PATTERN_HAISOU_SHIME || $pattern === Tmrc00Define::PATTERN_HAISOU): ?>
        <div class="description-square delivery-holiday">休</div>
        <div>：配送休み</div>
        <div class="description-square irregular-shime"></div>
        <div>：<span id="irregular_loadMeisai" class="link-text">通常とは異なる締め処理</span></div>
    <?php endif; ?>
</div>
<div id="detailArea_loadMeisai">
    <table id="detailTable_loadMeisai" class="border-table">
        <colgroup>
            <col span="1" class="col-label">
            <?php foreach ($colList as $date): ?>
                <col span="1" class="col-day">
            <?php endforeach; ?>
        </colgroup>
        <thead>
        <tr>
            <td class="criteria-cell-label table-cell-center">
                配送パターン名
            </td>
            <td class="criteria-cell-label table-cell-center" colspan="31">
                <?= Tmrc00Define::getColHeaderNameByPattern($pattern); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label table-cell-center" rowspan="3">
                <?= Tmrc00Define::getDateNameByPattern($pattern); ?>
            </td>
            <?php foreach ($monthList as $month => $colCount): ?>
                <td class="cell-plain cell-month" colspan="<?= $colCount; ?>"><?= $month; ?>月</td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <?php foreach ($colList as $date): ?>
                <td class="cell-plain <?= Tmrc00Define::getCellColorClass($date); ?>"><?= $date['日']; ?></td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <?php foreach ($colList as $date): ?>
                <td class="cell-plain <?= Tmrc00Define::getCellColorClass($date); ?>"><?= DateTimeUtility::getWeekdayAbbrByWeekdayNumber($date['曜日']); ?></td>
            <?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rowList as $row1): ?>
            <tr>
                <td colspan="32" class="cell-group-level-1">
                    <?= $row1['text']; ?>
                </td>
            </tr>
            <?php foreach ($row1['list'] as $row2): ?>
                <?php foreach ([0, 1] as $added): ?>
                    <?php if ($added === 0 || $row2['hasAdd']): ?>
                        <?php
                        //通常は１周、追加配送がある場合は２周
                        $keyPrefix = $row1['key'] . '-' . $row2['code'] . '-' . $added . '-';
                        ?>
                        <tr>
                            <td rowspan="2" class="cell-group-level-2 cell-delivery-pattern-<?= $row2['hasAdd'] ?>-<?= $added; ?>">
                                <?= $added ? '即受追加' : $row2['name']; ?>
                            </td>
                            <?php foreach ($colList as $date): ?>
                                <?php
                                //上側セルの表示用情報を取得
                                list($text, $colorClass) = Tmrc00Define::getCellContents($pattern, Tmrc00Define::UPPER_SIDE, $detailList, $keyPrefix, $date);
                                ?>
                                <td class="cell-plain cell-upper-side <?= $colorClass; ?>">
                                    <?= $text; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <?php foreach ($colList as $date): ?>
                                <?php
                                //下側セルの表示用情報を取得
                                list($text, $colorClass) = Tmrc00Define::getCellContents($pattern, Tmrc00Define::LOWER_SIDE, $detailList, $keyPrefix, $date);
                                ?>
                                <td class="cell-plain cell-lower-side <?= $colorClass; ?>">
                                    <?= $text; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($pattern !== Tmrc00Define::PATTERN_HAISOU): ?>
    <div id="attention_loadMeisai">
        注意）1日のサイクルは04:01～28:00（04:00）となります
    </div>
<?php endif; ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

