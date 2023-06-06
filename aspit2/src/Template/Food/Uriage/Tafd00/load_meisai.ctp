<?php
//インポート
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $pageList
 * @var string        $pageCode
 * @var array         $detailList
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
$pageCodeList = array_keys($pageList);
$rowspan = count($detailList) * 2;
$count = 0;
?>

<?php if (count($detailList) > 0): ?>
    <table id="pageInfoArea_loadMeisai" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>対象期間</label>
            </td>
            <td>
                <?= $detailList[0]['対象期間テキスト'] ?>
            </td>
        </tr>
        <?php if ($requestData['dateMethod'] === '2'): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>固定費日割</label>
                </td>
                <td>
                    <?= $detailList[0]['固定費日割'] == '1' ? "する" : "しない" ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <?php
    $pagingData->page = array_search($pageCode, $pageCodeList) + 1;
    $pagingData->maxpage = count($pageCodeList);
    ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <div id="paginationAreaLeft" class="flexbox-flex-start">
            <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_'); ?>
                <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_'); ?>
                <?= $this->AspitFood->select('loadMeisai_page', $pageList, ['id' => 'loadMeisai_page', 'val' => $pageCode]); ?>
                <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_'); ?>
                <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_'); ?>
            <?php endif; ?>
        </div>
        <div id="paginationAreaRight" class="flexbox-flex-end">
            <?php if ($pagingData->maxpage > 1): ?>
                <div id="previewAll_loadMeisai" class="toggle-checkbox-button text-button">全データ出力</div>
                <div id="previewPage_loadMeisai" class="toggle-checkbox-button text-button">選択データ出力</div>
            <?php else: ?>
                <div id="previewAll_loadMeisai" class="toggle-checkbox-button text-button">データ出力</div>
            <?php endif; ?>
        </div>
    </div>

    <div id="detailArea_loadMeisai">
        <div id="comment_loadMeisai" class="flexbox-flex-end">※固定費日割の対象は家賃、減価償却費、諸経費です。</div>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-saleChannel">販売チャネル</td>
                <td class="col-uriage col-money-rate">売上（円）<br>売上比率（％）</td>
                <td class="col-genka col-money-rate">原価額（円）<br>原価率（％）</td>
                <td class="col-labor-cost col-money-rate">人件費（円）<br>人件費率（％）</td>
                <td class="col-packing-material-fee col-money-rate">包材代（円）<br>包材代率（％）</td>
                <td class="col-sales-commission col-money-rate">販売手数料（円）<br>販売手数料率（％）</td>
                <td class="col-marginal-profit col-money-rate description">
                    限界利益額 (円）<br>限界利益率（％）
                    <input type="hidden" class="id" value="description_marginal_profit">
                </td>
                <td class="col-rent col-money-rate">家賃</td>
                <td class="col-depreciation col-money-rate">減価償却費</td>
                <td class="col-expenses col-money-rate">諸経費</td>
                <td class="col-Operating-income col-money-rate description">
                    営業利益
                    <input type="hidden" class="id" value="description_operating_income">
                </td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($detailList as $item): ?>
                <tr>
                    <td class="text-saleChannel"><?= h($item['販売チャネル名称']) ?></td>
                    <td class="text-money-rate"><?= h(number_format($item['売上'])) ?></td>
                    <td class="text-money-rate"><?= h(number_format($item['原価額'], 2, '.', ',')) ?></td>
                    <td class="text-money-rate"><?= h(number_format($item['人件費'])) ?></td>
                    <td class="text-money-rate"><?= h(number_format($item['包材代'])) ?></td>
                    <td class="text-money-rate"><?= h(number_format($item['販売手数料'])) ?></td>
                    <td class="text-money-rate"><?= h(number_format($item['限界利益額'])) ?></td>
                    <?php if ($count == 0): ?>
                        <td class="text-money-rate" rowspan="<?= $rowspan ?>"><?= h(number_format($item['家賃'])) ?>
                            <br><?= h(number_format($item['家賃率'])) ?>%
                        </td>
                        <td class="text-money-rate"
                            rowspan="<?= $rowspan ?>"><?= h(number_format($item['減価償却費'])) ?>
                            <br><?= h(number_format($item['減価償却費率'])) ?>%
                        </td>
                        <td class="text-money-rate" rowspan="<?= $rowspan ?>"><?= h(number_format($item['諸経費'])) ?>
                            <br><?= h(number_format($item['諸経費率'])) ?>%
                        </td>
                        <td class="text-money-rate"
                            rowspan="<?= $rowspan ?>"><?= h(number_format($item['営業利益'])) ?>
                            <br><?= h(number_format($item['営業利益率'])) ?>%
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td></td>
                    <td class="text-money-rate"><?= h(number_format($item['売上比率'], 2)) ?>%</td>
                    <td class="text-money-rate"><?= h(number_format($item['原価率'], 2)) ?>%</td>
                    <td class="text-money-rate"><?= h(number_format($item['人件費率'], 2)) ?>%</td>
                    <td class="text-money-rate"><?= h(number_format($item['包材代率'], 2)) ?>%</td>
                    <td class="text-money-rate"><?= h(number_format($item['販売手数料率'], 2)) ?>%</td>
                    <td class="text-money-rate"><?= h(number_format($item['限界利益率'], 2)) ?>%</td>
                </tr>
                <?php $count++; ?>
            <?php endforeach; ?>
            <tr>
                <td class="text-saleChannel">合計</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計売上'])) ?></td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計原価額'], 2, '.', ',')) ?></td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計人件費'])) ?></td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計包材代'])) ?></td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計販売手数料'])) ?></td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計限界利益額'])) ?></td>
                <td class="text-money-rate" colspan="3"><?= h(number_format($detailList[0]['固定費'])) ?></td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['営業利益'])) ?></td>
            </tr>
            <tr>
                <td></td>
                <td class="text-money-rate">100.00%</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計原価率'], 2)) ?>%</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計人件費率'], 2)) ?>%</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計包材代率'], 2)) ?>%</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計販売手数料率'], 2)) ?>%</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['合計限界利益率'], 2)) ?>%</td>
                <td class="text-money-rate" colspan="3"><?= h(number_format($detailList[0]['固定費率'], 2)) ?>%</td>
                <td class="text-money-rate"><?= h(number_format($detailList[0]['営業利益率'], 2)) ?>%</td>
            </tr>
            </tbody>
        </table>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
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
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

