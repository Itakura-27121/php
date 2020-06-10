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
    $month = $date->format('n');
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
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => $requestData['createDateTime']]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('pattern', ['val' => $requestData['pattern']]); ?>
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
    $pageInfoListList[0][2] = Tmrc00Define::getPatternName($requestData['pattern']);
    //・対象期間
    $pageInfoListList[1][0] = '対象期間';
    $pageInfoListList[1][1] = '：';
    $pageInfoListList[1][2] = $targetRange;
    //・企業
    if ($workUserType === UserType::SHIIRE) {
        $pageInfoListList[2][0] = '企業';
        $pageInfoListList[2][1] = '：';
        $pageInfoListList[2][2] = '企業名称';
    } elseif ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER) {
        $pageInfoListList[0][3] = '企業';
        $pageInfoListList[0][4] = '：';
        $pageInfoListList[0][5] = '企業名称';
    }
    //・店舗
    if ($workUserType === UserType::SHIIRE) {
        $pageInfoListList[2][3] = '店舗';
        $pageInfoListList[2][4] = '：';
        $pageInfoListList[2][5] = '店舗名称';
    } elseif (!$isTenpo) {
        $pageInfoListList[1][3] = '店舗';
        $pageInfoListList[1][4] = '：';
        if ($requestData['pageUnit'] === Tmrc00Define::PAGE_UNIT_SHIIRE) {
            $pageInfoListList[1][5] = $requestData['tenpoName'];
        } else {
            if (count($pageList) === 1) {
                $pageInfoListList[1][5] = $this->AspitFood->hidden('loadMeisai_page', ['val' => $pageCode]) . $pageList[$pageCode];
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
            $pageInfoListList[2][0] = '仕入先';
            $pageInfoListList[2][1] = '：';
            $pageInfoListList[2][2] = '仕入先名称';
        } else {
            $pageInfoListList[2][3] = '仕入先';
            $pageInfoListList[2][4] = '：';
            if ($requestData['pageUnit'] === Tmrc00Define::PAGE_UNIT_SHIIRE) {
                if (count($pageList) === 1) {
                    $pageInfoListList[1][5] = $this->AspitFood->hidden('loadMeisai_page', ['val' => $pageCode]) . $pageList[$pageCode];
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
        <div id="previewAll_loadMeisai" class="toggle-checkbox-button text-button">全データ出力</div>
        <div id="previewPage_loadMeisai" class="toggle-checkbox-button text-button">選択データ出力</div>
    <?php else: ?>
        <div id="previewAll_loadMeisai" class="toggle-checkbox-button text-button">データ出力</div>
    <?php endif; ?>
    <?= $this->AspitPaginator->prev($dummyPagingData, 'loadMeisai_'); ?>
    <?= $this->AspitPaginator->next($dummyPagingData, 'loadMeisai_'); ?>
</div>
<div id="descriptionArea_loadMeisai" class="flexbox-flex-start">
    <div class="description-square setting-change"></div>
    <div>：<?= Tmrc00Define::getSettingChangeNameByPattern($requestData['pattern']); ?></div>
    <?php if ($requestData['pattern']): ?>
        <div class="description-square delivery-holiday">休</div>
        <div>：配送休み</div>
        <div class="description-square irregular-shime"></div>
        <div>：<span id="irregular_loadMeisai" class="link-text">通常とは異なる締め処理</span></div>
    <?php endif; ?>
</div>
<div id="detailArea_loadMeisai">
    <table id="detailTable_loadMeisai" class="border-table">
        <thead>
        <tr>
            <td class="criteria-cell-label table-cell-center">配送パターン名</td>
            <td class="criteria-cell-label table-cell-center"
                colspan="31"><?= Tmrc00Define::getColHeaderNameByPattern($requestData['pattern']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label table-cell-center"
                rowspan="3"><?= Tmrc00Define::getDateNameByPattern($requestData['pattern']); ?></td>
            <?php foreach ($monthList as $month => $colCount): ?>
                <td class="cell-plain" colspan="<?= $colCount; ?>"><?= $month; ?>月</td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <?php foreach ($colList as $date): ?>
                <td class="cell-plain cell-weekday-<?= DateTimeUtility::getWeekdayNumber($date); ?>"><?= $date->format('j'); ?></td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <?php foreach ($colList as $date): ?>
                <td class="cell-plain cell-weekday-<?= DateTimeUtility::getWeekdayNumber($date); ?>"><?= DateTimeUtility::getWeekdayAbbr($date); ?></td>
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
                <?php
                $keyPrefix = $row1['key'] . '-' . $row2['code'] . '-0-';
                ?>
                <tr>
                    <td rowspan="2" class="cell-group-level-2">
                        <?= $row2['name']; ?>
                    </td>
                    <?php foreach ($colList as $date): ?>
                        <?php
                        //TODO: とりあえず、配送・締情報の場合
                        $key = $keyPrefix . $date->format(DateTimeUtility::DATE);
                        $hacchuDay = '';
                        $colorClass = 'cell-weekday-' . DateTimeUtility::getWeekdayNumber($date);
                        if (array_key_exists($key, $detailList)) {
                            $detailData = $detailList[$key];
                            if ($detailData['配送休日フラグ']) {
                                if ($detailData['配送設定臨時フラグ']) {
                                    $colorClass = 'cell-delivery-holiday';
                                }
                            } else {
                                $hacchuDay = date_create_immutable($detailData['発注日'])->format('j');
                                if ($detailData['配送設定臨時フラグ']) {
                                    $colorClass = 'cell-setting-change';
                                }
                                if ($detailData['例外締処理フラグ']) {
                                    $colorClass = 'cell-irregular-shime';
                                }
                                if ($date->format('Y/m') !== date_create_immutable($detailData['発注日'])->format('Y/m')) {
                                    $colorClass .= ' cell-different-month';
                                }
                            }
                        }
                        ?>
                        <td class="cell-plain cell-upper-side <?= $colorClass; ?>">
                            <?= $hacchuDay; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <?php foreach ($colList as $date): ?>
                        <?php
                        //TODO: とりあえず、配送・締情報の場合
                        $key = $keyPrefix . $date->format(DateTimeUtility::DATE);
                        $shimeTime = '';
                        $colorClass = 'cell-weekday-' . DateTimeUtility::getWeekdayNumber($date);
                        if (array_key_exists($key, $detailList)) {
                            $detailData = $detailList[$key];
                            if ($detailData['配送休日フラグ']) {
                                if ($detailData['配送設定臨時フラグ']) {
                                    $shimeTime = '休';
                                    $colorClass = 'cell-delivery-holiday';
                                }
                            } else {
                                $shimeTime = str_replace(':', '', $detailData['発注締時間']);
                            }
                        }
                        ?>
                        <td class="cell-plain cell-lower-side <?= $colorClass; ?>">
                            <?= $shimeTime; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($requestData['pattern'] !== Tmrc00Define::PATTERN_HAISOU): ?>
    <div id="attention_loadMeisai">
        注意）1日のサイクルは04:01～28:00（04:00）となります
    </div>
<?php endif; ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

