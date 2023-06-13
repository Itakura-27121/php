<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」のスマートフォン用load_meisai.ctp とload_meisai_for_append.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $tenpoData
 * @var array         $pageList
 * @var array         $tenpoDetailList
 * @var array         $totalAndKoteihiList
 * @var int           $key
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
?>
<table id="detailTable_loadMeisai_smartphone_<?= h($key) ?>" class="meisai-table border-table">
    <thead>
    <tr>
        <td class="criteria-cell-label list-area" colspan="3">
            <div class="flexbox-space-between">
                <div class="tenpo-container flexbox-flex-start">
                    <div>
                        <div class="arrow-button arrow-right" data-key="<?= h($key) ?>"
                             data-target="tenpo"></div>
                    </div>
                    <span class="nowrap tenpo-list-text">店舗：</span>
                    <span><?= h($tenpoData['店舗名称']) ?></span>
                </div>
            </div>
        </td>
    </tr>
    </thead>
    <tbody class="detail-item-row display-none">
    <?php foreach ($tenpoDetailList[$tenpoData['店舗CD']] as $item): ?>
        <tr>
            <td class="sales-uriage-cell" colspan="3">
                <div class="flexbox-space-between">
                    <div class="flexbox-flex-start">
                        <div class="">
                            <div class="arrow-button arrow-right arrow-adjustment"
                                 data-key="<?= h($key) ?>" data-target="detail"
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
        <tr class="detail-line detail-header detail-item-<?= h($key . '-' . $item['販売チャネルCD']) ?> display-none">
            <td></td>
            <td>金額</td>
            <td>売上比</td>
        </tr>
        <tr class="detail-line detail-text detail-item-<?= h($key . '-' . $item['販売チャネルCD']) ?> display-none">
            <td>原価額</td>
            <td><?= h(number_format($item['原価額'], 2, '.', ',')) ?></td>
            <td><?= h(number_format($item['原価率'], 2)) ?>%</td>
        </tr>
        <tr class="detail-line detail-text detail-item-<?= h($key . '-' . $item['販売チャネルCD']) ?> display-none">
            <td>人件費</td>
            <td><?= h(number_format($item['人件費'])) ?></td>
            <td><?= h(number_format($item['人件費率'], 2)) ?>%</td>
        </tr>
        <tr class="detail-line detail-text detail-item-<?= h($key . '-' . $item['販売チャネルCD']) ?> display-none">
            <td>包材代</td>
            <td><?= h(number_format($item['包材代'])) ?></td>
            <td><?= h(number_format($item['包材代率'], 2)) ?>%</td>
        </tr>
        <tr class="detail-line detail-text detail-item-<?= h($key . '-' . $item['販売チャネルCD']) ?> display-none">
            <td>販売手数料</td>
            <td><?= h(number_format($item['販売手数料'])) ?></td>
            <td><?= h(number_format($item['販売手数料率'], 2)) ?>%</td>
        </tr>
        <tr class="detail-line detail-text detail-item-<?= h($key . '-' . $item['販売チャネルCD']) ?> display-none">
            <td class="description">
                限界利益額
                <input type="hidden" class="id" value="description_marginal_profit">
            </td>
            <td><?= h(number_format($item['限界利益額'])) ?></td>
            <td><?= h(number_format($item['限界利益率'], 2)) ?>%</td>
        </tr>
    <?php endforeach; ?>
    <tr>
        <td class="sales-uriage-cell" colspan="3">
            <div class="flexbox-space-between">
                <div class="flexbox-flex-start">
                    <div class="">
                        <div class="arrow-button arrow-right arrow-adjustment" data-key="<?= h($key) ?>"
                             data-target="detail" data-id="total"></div>
                    </div>
                    <div>
                        <span class="nowrap sales-uriage-text sales-channel-name-list">合計</span>
                        <span class="nowrap sales-uriage-text">売上：</span>
                        <span class="uriage-text"><?= h($totalAndKoteihiList[$tenpoData['店舗名称']]['合計売上']) ?></span>
                        <span class="nowrap uriage-ratio">売上比率：</span>
                        <span><?= $totalAndKoteihiList[$tenpoData['店舗名称']]['合計売上'] === '0' ? '0.00%' : '100.00%' ?>%</span>
                    </div>
                </div>
            </div>
        </td>
    </tr>
    <tr class="detail-line detail-header detail-item-<?= h($key) ?>-total display-none">
        <td></td>
        <td>金額</td>
        <td>売上比</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-total display-none">
        <td>原価額</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計原価額'], 2, '.', ',')) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計原価率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-total display-none">
        <td>人件費</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計人件費'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計人件費率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-total display-none">
        <td>包材代</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計包材代'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計包材代率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-total display-none">
        <td>販売手数料</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計販売手数料'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計販売手数料率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-total display-none">
        <td class="description">
            限界利益額
            <input type="hidden" class="id" value="description_marginal_profit">
        </td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計限界利益額'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['合計限界利益率'], 2)) ?>%</td>
    </tr>
    <tr>
        <td class="sales-uriage-cell" colspan="3">
            <div class="flexbox-space-between">
                <div class="flexbox-flex-start">
                    <div class="">
                        <div class="arrow-button arrow-right arrow-adjustment" data-key="<?= h($key) ?>"
                             data-target="detail" data-id="other"></div>
                    </div>
                    <div>
                        <span class="nowrap sales-uriage-text sales-channel-name-list">固定費・営業利益</span>
                        <span class="nowrap sales-uriage-text comment-loadMeisai">※固定費日割の対象は家賃、減価償却費、諸経費です。</span>
                    </div>
                </div>
            </div>
        </td>
    </tr>
    <tr class="detail-line detail-header detail-item-<?= h($key) ?>-other display-none">
        <td></td>
        <td>金額</td>
        <td>売上比</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-other display-none">
        <td>家賃</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['家賃'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['家賃率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-other display-none">
        <td>減価償却費</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['減価償却費'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['減価償却費率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-other display-none">
        <td>諸経費</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['諸経費'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['諸経費率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-other display-none">
        <td>固定費合計</td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['固定費'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['固定費率'], 2)) ?>%</td>
    </tr>
    <tr class="detail-line detail-text detail-item-<?= h($key) ?>-other display-none">
        <td class="description">
            営業利益
            <input type="hidden" class="id" value="description_operating_income">
        </td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['営業利益'])) ?></td>
        <td><?= h(number_format($totalAndKoteihiList[$tenpoData['店舗名称']]['営業利益率'], 2)) ?>%</td>
    </tr>
    </tbody>
</table>
