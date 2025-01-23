<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $searchResult
 * @var mixed[]       $newPageUnit
 * @var string        $pageNumber
 * @var string        $totalPageNumber
 * @var string        $createDateTime
 * @var string        $newPageMethod
 * @var string        $meisaiOutputContentsMethod
 * @var string        $meisaiOutputContentsCheckBox
 * @var array         $meisaiFormData
 * @var bool          $isShowAttentionMessage
 * @var bool          $reducedTaxRateStartFlag
 *
 * @version  Rev 19.7.25  No.18_015 軽減税率対応(s-57) - ③受発注：出力機能 by 村井
 * @version  Rev 25.1.14  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by メーダーヴィ
 */
?>

<?php if (count($searchResult) > 0): ?>
    <?php if ($isShowAttentionMessage): ?>
        <div class="notice-taxRate">※年月日が<?= h($meisaiFormData['reducedTaxRateStartDate']); ?>
            を含む月度より前の税抜仕入金額は内税込み、消費税は外税消費税となります
        </div>
    <?php endif; ?>
    <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="flexbox-flex-start">
        <?php if ($pageNumber > 1): ?>
            <div id="pageFirst" class="pagination-button text-button">|<span class="pagination-symbol-prev"></span>
            </div>
            <div id="pagePrev" class="pagination-button text-button"><span class="pagination-symbol-prev"></span></div>
        <?php endif; ?>
        <?= $this->AspitFood->select('newPageUnit', $newPageUnit, ['id' => 'newPageUnit', 'class' => 'width-full', 'val' => h($pageNumber)]); ?>
        <?php if ($pageNumber < $totalPageNumber): ?>
            <div id="pageNext" class="pagination-button text-button"><span class="pagination-symbol-next"></span></div>
            <div id="pageLast" class="pagination-button text-button"><span class="pagination-symbol-next"></span>|</div>
        <?php endif; ?>
    </div>
    <div id="detailArea">
        <?php if ($meisaiOutputContentsMethod === "1" || $meisaiOutputContentsMethod === "2" || $meisaiOutputContentsMethod === "3" || $meisaiOutputContentsMethod === "8"): ?>
        <table id="detailTableTSR330_meisai_tenpo" class="detail-table">
            <?php elseif ($meisaiOutputContentsMethod === "4" || $meisaiOutputContentsMethod === "9"): ?>
            <table id="detailTableTSR330_meisai_voucherSum" class="detail-table">
                <?php elseif ($meisaiOutputContentsMethod === "5" || $meisaiOutputContentsMethod === "10"): ?>
                <?php
                if ($reducedTaxRateStartFlag):
                    $className = 'reduced-tax-rate-after';
                else:
                    $className = 'reduced-tax-rate-before';
                endif;
                ?>
                <table id="detailTableTSR330_meisai_voucher" class="detail-table <?= h($className) ?>">
                    <?php endif; ?>
                    <thead id="meisai_Head">
                    <?php if ($meisaiOutputContentsMethod === "1" || $meisaiOutputContentsMethod === "2" || $meisaiOutputContentsMethod === "3" || $meisaiOutputContentsMethod === "8"): ?>
                        <tr>
                            <?php if ($meisaiOutputContentsMethod === "1"): ?>
                                <td class="meisai-head-tenpo-col1">店舗コード</td>
                                <td class="meisai-head-tenpo-col2">店舗名</td>
                            <?php elseif ($meisaiOutputContentsMethod === "2"): ?>
                                <td class="meisai-head-tenpo-col1">部門コード</td>
                                <td class="meisai-head-tenpo-col2">部門名</td>
                            <?php elseif ($meisaiOutputContentsMethod === "3"): ?>
                                <td class="meisai-head-tenpo-col1">科目コード</td>
                                <td class="meisai-head-tenpo-col2">科目名</td>
                            <?php elseif ($meisaiOutputContentsMethod === "8"): ?>
                                <td class="meisai-head-tenpo-col1">営業所コード</td>
                                <td class="meisai-head-tenpo-col2">営業所名</td>
                            <?php endif; ?>
                            <td class="meisai-head-tenpo-col3">
                                <?php if (!$reducedTaxRateStartFlag): ?>
                                    仕入金額
                                <?php else: ?>
                                    税抜仕入金額
                                <?php endif; ?>
                            </td>
                            <td class="meisai-head-tenpo-col4">消費税</td>
                            <td class="meisai-head-tenpo-col5">税込仕入金額</td>
                        </tr>
                    <?php elseif ($meisaiOutputContentsMethod === "4" || $meisaiOutputContentsMethod === "9"): ?>
                        <tr>
                            <td class="meisai-head-voucherSum-col1">年月日</td>
                            <td class="meisai-head-voucherSum-col2">伝票番号</td>
                            <td class="meisai-head-voucherSum-col3">伝票区分</td>
                            <td class="meisai-head-voucherSum-col4">
                                <?php if (!$reducedTaxRateStartFlag): ?>
                                    仕入金額
                                <?php else: ?>
                                    税抜仕入金額
                                <?php endif; ?>
                            </td>
                            <td class="meisai-head-voucherSum-col5">消費税</td>
                            <td class="meisai-head-voucherSum-col6">税込仕入金額</td>
                        </tr>
                    <?php elseif ($meisaiOutputContentsMethod === "5" || $meisaiOutputContentsMethod === "10"): ?>
                        <tr>
                            <td class="meisai-head-voucher-col1">年月日</td>
                            <td class="meisai-head-voucher-col2">伝票番号</td>
                            <td class="meisai-head-voucher-col3">伝票区分</td>
                            <td class="meisai-head-voucher-col4">商品番号</td>
                            <td class="meisai-head-voucher-col5">商品名</td>
                            <?php if ($reducedTaxRateStartFlag): ?>
                                <td class="meisai-head-voucher-col12">税率</td>
                            <?php endif; ?>
                            <td class="meisai-head-voucher-col6">数量</td>
                            <td class="meisai-head-voucher-col7">単位</td>
                            <td class="meisai-head-voucher-col8">
                                <?php if (!$reducedTaxRateStartFlag): ?>
                                    単価
                                <?php else: ?>
                                    <?= h($searchResult[0]['単価ラベル']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="meisai-head-voucher-col9">
                                <?php if (!$reducedTaxRateStartFlag): ?>
                                    仕入金額
                                <?php else: ?>
                                    <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                        税抜仕入金額
                                    <?php else: ?>
                                        <?= h($searchResult[0]['仕入金額ラベル']) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                <td class="meisai-head-voucher-col10">消費税</td>
                                <td class="meisai-head-voucher-col11">税込仕入金額</td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    </thead>
                    <tbody id="meisai_Body">
                    <?php foreach ($searchResult as $key => $row): ?>
                        <?php /*▼▼▼ 改ページ、小計のヘッダ ▼▼▼*/ ?>
                        <?php if ($row['明細区分'] === "1" || $row['明細区分'] === "4" || $row['明細区分'] === "5" || $row['明細区分'] === "6" || $row['明細区分'] === "7" || $row['明細区分'] === "8" || $row['明細区分'] === "17"): ?>
                            <tr class="meisai-header-line-<?= h($row['明細区分']) ?>">
                                <?php if ($meisaiOutputContentsMethod === "1" || $meisaiOutputContentsMethod === "2" || $meisaiOutputContentsMethod === "3" || $meisaiOutputContentsMethod === "8"): ?>
                                <td class="meisai-header" colspan="5">
                                    <?php elseif ($meisaiOutputContentsMethod === "4" || $meisaiOutputContentsMethod === "9"): ?>
                                <td class="meisai-header" colspan="6">
                                    <?php elseif ($meisaiOutputContentsMethod === "5" || $meisaiOutputContentsMethod === "10"): ?>
                                    <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                    <?php if ($reducedTaxRateStartFlag): ?>
                                <td class="meisai-header" colspan="12">
                                    <?php else: ?>
                                <td class="meisai-header" colspan="11">
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <?php if ($reducedTaxRateStartFlag): ?>
                                <td class="meisai-header" colspan="10">
                                    <?php else: ?>
                                <td class="meisai-header" colspan="9">
                                    <?php endif; ?>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                    <span><?= h($row['明細表示左']) ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php /*▼▼▼ 明細出力 ▼▼▼*/ ?>
                        <?php if ($row['明細区分'] === "9"): ?>
                            <?php /*▼▼▼ 明細出力単位：店舗/部門/営業所/科目合計 ▼▼▼*/ ?>
                            <?php if ($meisaiOutputContentsMethod === "1" || $meisaiOutputContentsMethod === "2" || $meisaiOutputContentsMethod === "3" || $meisaiOutputContentsMethod === "8"): ?>
                                <tr>
                                    <td class="meisai-data-tenpo-col1">
                                        <span><?= h($row['明細表示CD']) ?></span>
                                    </td>
                                    <td class="meisai-data-tenpo-col2">
                                        <span><?= h($row['明細表示名称']) ?></span>
                                    </td>
                                    <td class="meisai-data-tenpo-col3">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(number_format($row['伝票金額'], 0)) ?></span>
                                        <?php else: ?>
                                            <span><?= h(($row['税抜仕入金額'] === null) ? '' : number_format($row['税抜仕入金額'], 0)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="meisai-data-tenpo-col4">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(number_format($row['伝票消費税額'], 0)) ?></span>
                                        <?php else: ?>
                                            <span><?= h(($row['消費税額'] === null) ? '' : number_format($row['消費税額'], 0)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="meisai-data-tenpo-col5">
                                        <span><?= h(($row['伝票合計金額'] === null) ? '' : number_format($row['伝票合計金額'], 0)) ?></span>
                                    </td>
                                </tr>
                                <?php /*▼▼▼ 明細出力単位：伝票合計 ▼▼▼*/ ?>
                            <?php elseif ($meisaiOutputContentsMethod === "4" || $meisaiOutputContentsMethod === "9"): ?>
                                <tr>
                                    <td class="meisai-data-voucherSum-col1">
                                        <span><?= h($row['精算仕入日']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucherSum-col2">
                                        <span><?= h($row['企業伝票番号']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucherSum-col3">
                                        <span><?= h($row['伝票区分名']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucherSum-col4">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(number_format($row['伝票金額'], 0)) ?></span>
                                        <?php else: ?>
                                            <span><?= h(($row['税抜仕入金額'] === null) ? '' : number_format($row['税抜仕入金額'], 0)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="meisai-data-voucherSum-col5">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(number_format($row['伝票消費税額'], 0)) ?></span>
                                        <?php else: ?>
                                            <span><?= h(($row['消費税額'] === null) ? '' : number_format($row['消費税額'], 0)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="meisai-data-voucherSum-col6">
                                        <span><?= h(($row['伝票合計金額'] === null) ? '' : number_format($row['伝票合計金額'], 0)) ?></span>
                                    </td>
                                </tr>
                                <?php /*▼▼▼ 明細出力単位：伝票明細 ▼▼▼*/ ?>
                            <?php elseif ($meisaiOutputContentsMethod === "5" || $meisaiOutputContentsMethod === "10"): ?>
                                <tr>
                                    <td class="meisai-data-voucher-col1">
                                        <span><?= h($row['精算仕入日']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucher-col2">
                                        <span><?= h($row['企業伝票番号']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucher-col3">
                                        <span><?= h($row['伝票区分名']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucher-col4">
                                        <span><?= h($row['企業食材CD']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucher-col5">
                                        <span><?= h($row['企業食材名称']) ?></span>
                                    </td>
                                    <?php if ($reducedTaxRateStartFlag): ?>
                                        <td class="meisai-data-voucher-col12">
                                            <span><?= h(($row['消費税率'] === null) ? '' : number_format($row['消費税率'], 0) . '%') ?></span>
                                        </td>
                                    <?php endif; ?>
                                    <td class="meisai-data-voucher-col6">
                                        <span><?= h(rtrim(rtrim(number_format($row['仕入数量'], 3), '0'), '.')) ?></span>
                                    </td>
                                    <td class="meisai-data-voucher-col7">
                                        <span><?= h($row['単価単位名']) ?></span>
                                    </td>
                                    <td class="meisai-data-voucher-col8">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(rtrim(rtrim(number_format($row['仕入単価'], 2), '0'), '.')) ?></span>
                                        <?php else: ?>
                                            <span><?= h(rtrim(rtrim(number_format($row['単価'], 2), '0'), '.')) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="meisai-data-voucher-col9">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(number_format($row['伝票金額'], 0)) ?></span>
                                        <?php else: ?>
                                            <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                                <span><?= h(($row['税抜仕入金額'] === null) ? '' : number_format($row['税抜仕入金額'], 0)) ?></span>
                                            <?php else: ?>
                                                <span><?= h(($row['仕入金額'] === null) ? '' : number_format($row['仕入金額'], 0)) ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                        <td class="meisai-data-voucher-col10">
                                            <span></span>
                                        </td>
                                        <td class="meisai-data-voucher-col11">
                                            <?php if (!$reducedTaxRateStartFlag): ?>
                                                <span></span>
                                            <?php else: ?>
                                                <span><?= h(($row['伝票合計金額'] === null) ? '' : number_format($row['伝票合計金額'], 0)) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php /*▼▼▼ 改ページ、小計のフッタ ▼▼▼*/ ?>
                        <?php if ($row['明細区分'] === "10" || $row['明細区分'] === "11" || $row['明細区分'] === "12" || $row['明細区分'] === "13" || $row['明細区分'] === "14" || $row['明細区分'] === "15" || $row['明細区分'] === "16" || $row['明細区分'] === "18"): ?>
                            <tr class="meisai-footer-line-<?= h($row['明細区分']) ?>">
                                <?php if ($meisaiOutputContentsMethod === "1" || $meisaiOutputContentsMethod === "2" || $meisaiOutputContentsMethod === "3" || $meisaiOutputContentsMethod === "8"): ?>
                            <td class="meisai-footer-co1" colspan="2">
                            <?php elseif ($meisaiOutputContentsMethod === "4" || $meisaiOutputContentsMethod === "9"): ?>
                            <td class="meisai-footer-co1" colspan="3">
                            <?php elseif ($meisaiOutputContentsMethod === "5" || $meisaiOutputContentsMethod === "10"): ?>
                            <?php if ($reducedTaxRateStartFlag): ?>
                            <td class="meisai-footer-co1" colspan="9">
                            <?php else: ?>
                                <td class="meisai-footer-co1" colspan="8">
                                    <?php endif; ?>
                                    <?php endif; ?>
                                    <span><?= h($row['明細表示右']) ?></span>
                                </td>
                                <td class="meisai-footer-co2">
                                    <?php if (!$reducedTaxRateStartFlag): ?>
                                        <span><?= h(number_format($row['伝票金額'], 0)) ?></span>
                                    <?php else: ?>
                                        <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                            <span><?= h(($row['税抜仕入金額'] === null) ? '' : number_format($row['税抜仕入金額'], 0)) ?></span>
                                        <?php else: ?>
                                            <span><?= h(($row['仕入金額'] === null) ? '' : number_format($row['仕入金額'], 0)) ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <?php if ($meisaiOutputContentsCheckBox === "0"): ?>
                                    <td class="meisai-footer-co3">
                                        <?php if (!$reducedTaxRateStartFlag): ?>
                                            <span><?= h(number_format($row['伝票消費税額'], 0)) ?></span>
                                        <?php else: ?>
                                            <span><?= h(($row['消費税額'] === null) ? '' : number_format($row['消費税額'], 0)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="meisai-footer-co4">
                                        <span><?= h(($row['伝票合計金額'] === null) ? '' : number_format($row['伝票合計金額'], 0)) ?></span>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
    </div>
    <input type="hidden" id="totalPageNumber" value="<?= h($totalPageNumber) ?>"/>
    <input type="hidden" id="createDateTime" value="<?= h($createDateTime) ?>"/>
    <input type="hidden" id="newPageMethod" value="<?= h($newPageMethod) ?>"/>
    <input type="hidden" id="meisaiOutputContentsMethod" value="<?= h($meisaiOutputContentsMethod) ?>"/>
    <input type="hidden" id="meisaiOutputContentsCheckBox" value="<?= h($meisaiOutputContentsCheckBox) ?>"/>
    <?= $this->Form->end(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
