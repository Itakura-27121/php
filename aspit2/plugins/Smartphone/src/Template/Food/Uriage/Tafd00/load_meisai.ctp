<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」の明細画面のCTPファイル（スマートフォン用）。
 *
 * TODO: 無限スクロール対応が必要な場合は、load_meisai_for_append.ctp と load_meisai_included.ctp が必要です。
 * TODO: その場合は当面の所、サンプルの『Spl020』を参照してください。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $pageList
 * @var string        $pageCode
 * @var string        $kigyoName
 * @var array         $colList
 * @var array         $detailList
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
$tenpoDetailList = [];
$totalAndKoteihiList = [];
foreach ($pageList as $tenpoCode => $tenpoName) {
    $tenpoDetailList += [$tenpoCode => []];
    $totalAndKoteihiList += [$tenpoName => []];
    $count = 1;
    foreach ($detailList as $row) {
        if ($row['店舗CD'] === (string)$tenpoCode) {
            $tenpoDetailList[$tenpoCode] += [
                $count => $row,
            ];
            if ($count === 1) {
                $totalAndKoteihiList[$tenpoName] += [
                    '合計売上'     => $row['合計売上'],
                    '合計原価額'    => $row['合計原価額'],
                    '合計原価率'    => $row['合計原価率'],
                    '合計人件費'    => $row['合計人件費'],
                    '合計人件費率'   => $row['合計人件費率'],
                    '合計包材代'    => $row['合計包材代'],
                    '合計包材代率'   => $row['合計包材代率'],
                    '合計販売手数料'  => $row['合計販売手数料'],
                    '合計販売手数料率' => $row['合計販売手数料率'],
                    '合計限界利益額'  => $row['合計限界利益額'],
                    '合計限界利益率'  => $row['合計限界利益率'],
                    '家賃'       => $row['家賃'],
                    '家賃率'      => $row['家賃率'],
                    '減価償却費'    => $row['減価償却費'],
                    '減価償却費率'   => $row['減価償却費率'],
                    '諸経費'      => $row['諸経費'],
                    '諸経費率'     => $row['諸経費率'],
                    '固定費'      => $row['固定費'],
                    '固定費率'     => $row['固定費率'],
                    '営業利益'     => $row['営業利益'],
                    '営業利益率'    => $row['営業利益率'],
                ];
            }
            $count++;
        }
    }
}
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_loadMeisai_smartphone">
    <?php
    //TODO: 無限スクロール対応の場合、load_meisai_for_append.ctpと共通でinclude
    //TODO: 無限スクロール対応の場合以下の内容は、『include 'load_meisai_included.ctp';』
    ?>
    <?php foreach ($pageList as $tenpoCode => $tenpoName): ?>
        <table id="detailTable_loadMeisai_smartphone_<?= h($tenpoCode) ?>" class="meisai-table border-table">
            <thead class="">
            <tr>
                <td class="criteria-cell-label list-area" colspan="3">
                    <div class="flexbox-space-between">
                        <div class="tenpo-container flexbox-flex-start">
                            <div>
                                <div class="arrow-button arrow-right" data-key="<?= h($tenpoCode) ?>"
                                     data-target="tenpo"></div>
                            </div>
                            <span class="nowrap tenpo-list-text">店舗：</span>
                            <span><?= h($tenpoName) ?></span>
                        </div>
                    </div>
                </td>
            </tr>
            </thead>
            <tbody class="detail-item-row display-none">
            <?php foreach ($tenpoDetailList[$tenpoCode] as $item): ?>
                <tr>
                    <td class="sales-uriage-cell" colspan="3">
                        <div class="flexbox-space-between">
                            <div class="flexbox-flex-start">
                                <div class="">
                                    <div class="arrow-button arrow-right arrow-adjustment"
                                         data-key="<?= h($tenpoCode) ?>" data-target="detail"
                                         data-id="<?= h($item['販売チャネルCD']) ?>"></div>
                                </div>
                                <div>
                                    <span class="nowrap sales-uriage-text">販売チャネル：</span>
                                    <span class="sales-channel-name-list"><?= h($item['販売チャネル名称']) ?></span>
                                    <span class="nowrap sales-uriage-text">売上：</span>
                                    <span class="uriage-text"><?= h($item['売上']) ?></span>
                                    <span class="nowrap uriage-ratio">売上比率：</span>
                                    <span><?= h(number_format($item['売上比率'], 2)) ?>%</span>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="detail-line detail-header detail-item-<?= h($tenpoCode . '-' . $item['販売チャネルCD']) ?> display-none">
                    <td></td>
                    <td>金額</td>
                    <td>売上比</td>
                </tr>
                <tr class="detail-line detail-text detail-item-<?= h($tenpoCode . '-' . $item['販売チャネルCD']) ?> display-none">
                    <td>原価額</td>
                    <td><?= h(number_format($item['原価額'], 2, '.', ',')) ?></td>
                    <td><?= h(number_format($item['原価率'], 2)) ?>%</td>
                </tr>
                <tr class="detail-line detail-text detail-item-<?= h($tenpoCode . '-' . $item['販売チャネルCD']) ?> display-none">
                    <td>人件費</td>
                    <td><?= h(number_format($item['人件費'])) ?></td>
                    <td><?= h(number_format($item['人件費率'], 2)) ?>%</td>
                </tr>
                <tr class="detail-line detail-text detail-item-<?= h($tenpoCode . '-' . $item['販売チャネルCD']) ?> display-none">
                    <td>包材代</td>
                    <td><?= h(number_format($item['包材代'])) ?></td>
                    <td><?= h(number_format($item['包材代率'], 2)) ?>%</td>
                </tr>
                <tr class="detail-line detail-text detail-item-<?= h($tenpoCode . '-' . $item['販売チャネルCD']) ?> display-none">
                    <td>販売手数料</td>
                    <td><?= h(number_format($item['販売手数料'])) ?></td>
                    <td><?= h(number_format($item['販売手数料率'], 2)) ?>%</td>
                </tr>
                <tr class="detail-line detail-text detail-item-<?= h($tenpoCode . '-' . $item['販売チャネルCD']) ?> display-none">
                    <td>限界利益額</td>
                    <td><?= h(number_format($item['限界利益額'])) ?></td>
                    <td><?= h(number_format($item['限界利益率'], 2)) ?>%</td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td class="sales-uriage-cell" colspan="3">
                    <div class="flexbox-space-between">
                        <div class="flexbox-flex-start">
                            <div class="">
                                <div class="arrow-button arrow-right arrow-adjustment" data-key="<?= h($tenpoCode) ?>"
                                     data-target="detail" data-id="total"></div>
                            </div>
                            <div>
                                <span class="nowrap sales-uriage-text sales-channel-name-list">合計</span>
                                <span class="nowrap sales-uriage-text">売上：</span>
                                <span class="uriage-text"><?= h($totalAndKoteihiList[$tenpoName]['合計売上']) ?></span>
                                <span class="nowrap uriage-ratio">売上比率：</span>
                                <span><?= $totalAndKoteihiList[$tenpoName]['合計売上'] === '0' ? '0.00%' : '100.00%' ?>%</span>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="detail-line detail-header detail-item-<?= h($tenpoCode . '-total') ?> display-none">
                <td></td>
                <td>金額</td>
                <td>売上比</td>
            </tr>
            <tr class="detail-line detail-text detail-item-<?= h($tenpoCode) ?>-total display-none">
                <td>原価額</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計原価額'], 2, '.', ',')) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計原価率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-<?= h($tenpoCode) ?>-total display-none">
                <td>人件費</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計人件費'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計人件費率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-<?= h($tenpoCode) ?>-total display-none">
                <td>包材代</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計包材代'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計包材代率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-<?= h($tenpoCode) ?>-total display-none">
                <td>販売手数料</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計販売手数料'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計販売手数料率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-<?= h($tenpoCode) ?>-total display-none">
                <td>限界利益額</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計限界利益額'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['合計限界利益率'], 2)) ?>%</td>
            </tr>
            <tr>
                <td class="sales-uriage-cell" colspan="3">
                    <div class="flexbox-space-between">
                        <div class="flexbox-flex-start">
                            <div class="">
                                <div class="arrow-button arrow-right arrow-adjustment" data-key="<?= h($tenpoCode) ?>"
                                     data-target="detail" data-id="other"></div>
                            </div>
                            <div>
                                <span class="nowrap sales-uriage-text sales-channel-name-list">固定費・営業利益</span>
                                <span class="nowrap sales-uriage-text">※固定費日割の対象は家賃と減価償却費です。</span>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr class="detail-line detail-header detail-item-<?= h($tenpoCode) ?>-other display-none">
                <td></td>
                <td>金額</td>
                <td>売上比</td>
            </tr>
            <tr class="detail-line detail-text detail-item-detail-item-<?= h($tenpoCode) ?>-other display-none">
                <td>家賃</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['家賃'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['家賃率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-detail-item-<?= h($tenpoCode) ?>-other display-none">
                <td>減価償却費</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['減価償却費'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['減価償却費率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-detail-item-<?= h($tenpoCode) ?>-other display-none">
                <td>諸経費</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['諸経費'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['諸経費率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-detail-item-<?= h($tenpoCode) ?>-other display-none">
                <td>固定費合計</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['固定費'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['固定費率'], 2)) ?>%</td>
            </tr>
            <tr class="detail-line detail-text detail-item-detail-item-<?= h($tenpoCode) ?>-other display-none">
                <td>営業利益</td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['営業利益'])) ?></td>
                <td><?= h(number_format($totalAndKoteihiList[$tenpoName]['営業利益率'], 2)) ?>%</td>
            </tr>
            </thead>
        </table>
    <?php endforeach; ?>
    <div id="loadingWait_loadMeisai" class="width-full flexbox-center display-none">
        <?= $this->AspitFood->loadingWaitIcon(); ?>
    </div>
    <div id="endBlock_loadMeisai" class="display-none">該当する明細情報を全て表示しました。</div>
</div>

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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'scrollForm', 'type' => 'post']); ?>
<input type="hidden" name="createDateTime" value="<?= $requestData['createDateTime'] ?>"/>
<input type="hidden" name="limit" value="<?= $pagingData->limit ?>"/>
<input type="hidden" name="page" value="<?= $pagingData->page ?>"/>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
