<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「有休管理表」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var int           $monthCount
 * @var array         $pageList
 * @var array         $detailDataList
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
 */
$pageCode = $requestData['pageCode'];
$pageCodeList = array_keys($pageList);
$pagingData = new PagingItem();
$pagingData->data = $pageList;
$pagingData->page = array_search($pageCode, $pageCodeList) + 1;
$pagingData->maxpage = count($pageCodeList);
$kigyoAbbr = '';
if ($requestData['fcmode'] === FcMode::FC_SEE && $detailDataList) {
    $kigyoAbbr = $detailDataList[0]['企業略称'];
}
if ($requestData['outputBusho']) {
    $bushoList = array_reduce($detailDataList, function (array $carry, array $detailData) {
        if (!array_key_exists($detailData['部署CD'], $carry)) {
            $carry[$detailData['部署CD']] = $detailData['部署名称'];
        }
        return $carry;
    }, [0 => '全ての部署']);
} else {
    $bushoList = [];
}
$existsUnused = array_reduce($detailDataList, function (bool $carry, array $detailData) {
    if ($detailData['有休取得目標未達']) {
        return true;
    }
    return $carry;
}, false);
?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="flexbox-flex-start">
        <div id="criteriaViewArea_loadMeisai" class="base-color-border">
            <table>
                <tr>
                    <td>対象年度：</td>
                    <td><?= h($requestData['nendo']) ?>年度</td>
                    <?php if ($requestData['fcmode'] === FcMode::FC_SEE): ?>
                        <td>企業名(R)：</td>
                        <td><?= h($kigyoAbbr) ?></td>
                    <?php endif; ?>
                </tr>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                    <tr>
                        <td>店舗名：</td>
                        <td>
                            <?= $this->AspitFood->select('pageCode_loadMeisai', $pageList, ['class' => 'width-full', 'val' => $pageCode]); ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if ($requestData['outputBusho']): ?>
                    <tr>
                        <td>部署名：</td>
                        <td>
                            <?= $this->AspitFood->select('bushoCode_loadMeisai', $bushoList, ['class' => 'width-full', 'val' => '0']); ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>従業員区分：</td>
                    <td><?= h($requestData['employeeKubun'] === '0' ? '社員' : ($requestData['employeeKubun'] === '1' ? 'PA' : '全員')) ?></td>
                </tr>
                <?php if ($requestData['employeeName']): ?>
                    <tr>
                        <td>従業員：</td>
                        <td><?= h($requestData['employeeName']) ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <?php if ($pagingData->maxpage > 1 || count($bushoList) > 1): ?>
            <div id="previewAll_loadMeisai" class="preview-pdf-button text-button">全データ出力</div>
            <div id="previewPage_loadMeisai" class="preview-pdf-button text-button">選択データ出力</div>
        <?php else: ?>
            <div id="previewAll_loadMeisai" class="preview-pdf-button text-button">データ出力</div>
        <?php endif; ?>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_'); ?>
        <?php endif; ?>
    </div>
    <div id="detailArea_loadMeisai">
        <?php if ($existsUnused): ?>
            <div id="headnote_loadMeisai">
                ※次回付与日まで残り<?= h(mb_convert_kana($monthCount, 'N')); ?>か月以内かつ有休取得日数が５日に満たない従業員
            </div>
        <?php endif; ?>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <?php if ($existsUnused): ?>
                    <td class=""></td>
                <?php endif; ?>
                <td class="code">従業員<br>コード</td>
                <td class="name">氏名</td>
                <td class="kubun">区分</td>
                <td class="date">前期有休<br>付与日</td>
                <td class="date">今期有休<br>付与日</td>
                <td class="days">前期<br>繰越日数</td>
                <td class="days">今期<br>付与日数</td>
                <td class="days">今期有休<br>取得日数</td>
                <td class="days">有休残日数</td>
                <td class="days">集計<br>労働日数</td>
                <td class="hours">集計<br>労働時間</td>
                <td class="description aggregation-period">集計期間<input type="hidden" class="id" value="description_aggregation_period"></td>
            </tr>
            </thead>
            <tbody>
            <?php
            $before = '';
            ?>
            <?php foreach ($detailDataList as $detailData): ?>
                <?php if ($requestData['outputBusho'] && $detailData['部署CD'] != $before): ?>
                    <tr class="busho-<?= h($detailData['部署CD']) ?>">
                        <td class="cell-group-header-level-1 table-cell-left" colspan="<?= $existsUnused ? 13 : 12 ?>">
                            <?= h($detailData['部署名称']) ?>
                        </td>
                    </tr>
                    <?php
                    $before = $detailData['部署CD'];
                    ?>
                <?php endif; ?>
                <tr class="busho-<?= h($detailData['部署CD']) ?>">
                    <?php if ($existsUnused): ?>
                        <td class=""><?= h($detailData['有休取得目標未達'] ? '※' : '') ?></td>
                    <?php endif; ?>
                    <td class="code">
                        <span class="link-text"
                              data-kigyo-code="<?= h($detailData['企業CD']) ?>"
                              data-shain-code="<?= h($detailData['社員CD']) ?>"
                              data-nendo="<?= h($requestData['nendo']) ?>">
                            <?= h($detailData['表示用社員CD']) ?>
                        </span>
                    </td>
                    <td class="name">
                        <span class="link-text"
                              data-kigyo-code="<?= h($detailData['企業CD']) ?>"
                              data-shain-code="<?= h($detailData['社員CD']) ?>"
                              data-nendo="<?= h($requestData['nendo']) ?>">
                            <?= h($detailData['氏名']) ?>
                        </span>
                    </td>
                    <td class="kubun"><?= h($detailData['従業員区分']) ?></td>
                    <td class="date"><?= h($detailData['前期有休付与日']) ?></td>
                    <td class="date"><?= h($detailData['今期有休付与日']) ?></td>
                    <td class="days"><?= h(number_format($detailData['前期繰越日数'], 1)) ?></td>
                    <td class="days"><?= h($detailData['今期有休付与日'] ? number_format($detailData['今期付与日数'], 1) : '') ?></td>
                    <td class="days"><?= h(number_format($detailData['今期有休取得日数'], 1)) ?></td>
                    <td class="days"><?= h(number_format($detailData['有休残日数'], 1)) ?></td>
                    <td class="days"><?= h($detailData['集計期間'] ? $detailData['集計労働日数'] : '') ?></td>
                    <td class="days"><?= h($detailData['集計期間'] ? number_format($detailData['集計労働時間'], 2) : '') ?></td>
                    <td class="aggregation-period"><?= h($detailData['集計期間']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($existsUnused): ?>
            <div id="footnote_loadMeisai">
                ※次回付与日まで残り<?= h(mb_convert_kana($monthCount, 'N')); ?>か月以内かつ有休取得日数が５日に満たない従業員
            </div>
        <?php endif; ?>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="nendo" value="<?= h($requestData['nendo']) ?>"/>
    <input type="hidden" name="kigyo" value="<?= h($requestData['kigyo']) ?>"/>
    <input type="hidden" name="kigyoName" value="<?= h($requestData['kigyoName']) ?>"/>
    <?php foreach ($requestData['tenpo'] as $value): ?>
        <input type="hidden" name="tenpo[]" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <input type="hidden" name="tenpoFirstSelected" value="<?= h($requestData['tenpoFirstSelected']) ?>"/>
    <?php foreach ($requestData['busho'] as $value): ?>
        <input type="hidden" name="busho[]" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <input type="hidden" name="bushoFirstSelected" value="<?= h($requestData['bushoFirstSelected']) ?>"/>
    <input type="hidden" name="employeeKubun" value="<?= h($requestData['employeeKubun']) ?>"/>
    <input type="hidden" name="employeeCode" value="<?= h($requestData['employeeCode']) ?>"/>
    <input type="hidden" name="filterUnused" value="<?= h($requestData['filterUnused']) ?>"/>
    <input type="hidden" name="sortOrder" value="<?= h($requestData['sortOrder']) ?>"/>
    <input type="hidden" name="outputBusho" value="<?= h($requestData['outputBusho'] ? 1 : 0) ?>"/>
    <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
    <input type="hidden" name="fcmode" value="<?= h($requestData['fcmode']) ?>"/>
    <input type="hidden" name="baseDate" value="<?= h($requestData['baseDate']) ?>"/>
    <input type="hidden" name="tenpoKubun" value="<?= h($requestData['tenpoKubun']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

