<?php
//インポート
use App\Common\Item\PagingItem;
use App\Controller\Food\Juchu\Item\Tjf050Define;
use App\View\AspitFoodView;

/**
 * 「出荷確定一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev 19.3.19  No.18_015 軽減税率対応(s-57) 新規作成 by 川村
 * @version Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 24.1.11  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 */

$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <?php if ($requestData['existHacchuKubun']): ?>
                    <td class="td-hacchu-kubun">発注区分<br/>対象</td>
                <?php endif; ?>
                <td class="td-master-tanka-reflect">マスタ<br/>単価反映</td>
                <?php if ($requestData['isKigyo']): ?>
                    <td class="td-name">仕入先名</td>
                <?php endif; ?>
                <?php if ($requestData['isChoai']): ?>
                    <td class="td-name">受注仕入先名</td>
                <?php endif; ?>
                <?php if ($requestData['existExpectEigyosho']): ?>
                    <td class="td-eigyosho-name">営業所名</td>
                <?php endif; ?>
                <td class="td-master-tanka-different">マスタとの<br/>単価差異</td>
                <?php if ($requestData['existSummaryKubun']): ?>
                    <td class="td-summary">摘要</td>
                <?php endif; ?>
                <?php if ($requestData['existUseSoftMerit']): ?>
                    <td class="td-number">発注書兼<br/>納品書No.</td>
                <?php endif; ?>
                <td class="td-number">伝票番号</td>
                <?php if ($requestData['existHacchuNoDesignation']): ?>
                    <td class="td-number">発注NO</td>
                <?php endif; ?>
                <td class="td-kubun">区分</td>
                <td class="td-date"><?= h($requestData['replaceNouhinDate']); ?></td>
                <?php if ($requestData['existPickingDate']): ?>
                    <td class="td-picking-date">ﾋﾟｯｷﾝｸﾞ日</td>
                <?php endif; ?>
                <?php if (!$requestData['isKigyo']): ?>
                    <td class="td-name">企業名</td>
                <?php endif; ?>
                <td class="td-name">店舗名</td>
                <td class="td-name">部門名</td>
                <td class="td-delivery-pattern-name">配送ﾊﾟﾀｰﾝ名</td>
                <?php if ($requestData['display_taxExcluded']): ?>
                    <td class="td-money">出荷金額<br/>(税抜)</td>
                <?php endif; ?>
                <?php if ($requestData['display_uchizeiIncluded']): ?>
                    <td class="td-money">出荷金額<br/>(内税込)</td>
                <?php endif; ?>
                <?php if ($requestData['display_taxIncluded']): ?>
                    <td class="td-money">出荷金額<br/>(税込)</td>
                <?php endif; ?>
                <td class="td-number">自社<br/>伝票番号</td>
                <td class="td-denpyo-issuance">伝票起票</td>
                <?php if ($requestData['existChoai']): ?>
                    <td class="td-name">帳合先名</td>
                <?php endif; ?>
                <?php if ($requestData['existDenpyoShubetsu']): ?>
                    <td class="td-denpyo-shubetsu">伝票種別</td>
                <?php endif; ?>
                <?php if ($requestData['existRemarksKubun']): ?>
                    <td class="td-remarks">備考</td>
                <?php endif; ?>
                <td class="td-denpyo-content">伝票内容</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="<?= Tjf050Define::getColorClassForMeisaiRow($row['自社伝票番号']); ?>">

                    <?php if ($requestData['existHacchuKubun']): ?>
                        <td class="td-hacchu-kubun">
                            <span><?= h($row['発注区分対象名称']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="td-master-tanka-reflect">
                        <?=
                        $this->AspitFood->checkbox('masterTankaReflect_' . $key, [
                            'class'    => $row['isDisabled'] ? '' : 'check',
                            'checked'  => $row['ﾏｽﾀ単価反映ﾌﾗｸﾞ'],
                            'disabled' => $row['isDisabled']
                        ]);
                        ?>
                        <?php if (!$row['isDisabled']): //更新対象の伝票 ?>
                            <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['val' => $row['企業CD']]); ?>
                            <?= $this->AspitFood->hidden('kigyoDenpyoNo_' . $key, ['val' => $row['企業伝票番号']]); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($requestData['isKigyo']): ?>
                        <td class="td-name">
                            <?= h($row['仕入先名']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['isChoai']): ?>
                        <td class="td-name">
                            <?= h($row['仕入先名']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existExpectEigyosho']): ?>
                        <td class="td-eigyosho-name">
                            <span><?= h($row['営業所名']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="td-master-tanka-different">
                        <span><?= h($row['ﾏｽﾀ単価差異名称']); ?></span>
                    </td>
                    <?php if ($requestData['existSummaryKubun']): ?>
                        <td class="td-summary">
                            <span><?= h($row['摘要名称']); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existUseSoftMerit']): ?>
                        <td class="td-number">
                            <span><?= h($row['発注書兼納品書番号名称']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="td-number">
                        <span class="link-text link-tjf060" data-kigyo-code="<?= h($row['企業CD']); ?>"
                              data-denpyo-no="<?= h($row['企業伝票番号']); ?>"
                              data-juchu-shiiresaki-code="<?= h($row['仕入先CD']); ?>"
                              data-juchu-eigyosho-code="<?= h($row['受注営業所CD']); ?>"><?= h($row['企業伝票番号']); ?></span>
                    </td>
                    <?php if ($requestData['existHacchuNoDesignation']): ?>
                        <td class="td-number">
                            <?= h($row['発注NO']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-kubun">
                        <span><?= h($row['伝票区分名称']); ?></span>
                    </td>
                    <td class="td-date">
                        <span><?= h($row['出荷日'] > '' ? date_create($row['出荷日'])->format('m/d') : ''); ?></span>
                    </td>
                    <?php if ($requestData['existPickingDate']): ?>
                        <td class="td-picking-date">
                            <span><?= h($row['ﾋﾟｯｷﾝｸﾞ日'] > '' ? date_create($row['ﾋﾟｯｷﾝｸﾞ日'])->format('m/d') : ''); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if (!$requestData['isKigyo']): ?>
                        <td class="td-name">
                            <span><?= h($row['企業名']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="td-name">
                        <span><?= h($row['店舗名']); ?></span>
                    </td>
                    <td class="td-name">
                        <span><?= h($row['部門名']); ?></span>
                    </td>
                    <td class="td-delivery-pattern-name">
                        <span><?= h($row['配送ﾊﾟﾀｰﾝ名']); ?></span>
                    </td>
                    <?php if ($requestData['display_taxExcluded']): ?>
                        <td class="td-money">
                            <span><?= h($row['taxExcluded']); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['display_uchizeiIncluded']): ?>
                        <td class="td-money">
                            <span><?= h($row['uchizeiIncluded']); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['display_taxIncluded']): ?>
                        <td class="td-money">
                            <span><?= h($row['taxIncluded']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="<?= Tjf050Define::getTableCellClassForJishaDenpyoNumber($row['自社伝票番号']); ?>">
                        <span><?= h($row['自社伝票番号']); ?></span>
                    </td>
                    <td class="td-denpyo-issuance">
                        <span><?= h($row['伝票起票']); ?></span>
                    </td>
                    <?php if ($requestData['existChoai']): ?>
                        <td class="td-name">
                            <?= h($row['帳合先名']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existDenpyoShubetsu']): ?>
                        <td class="td-denpyo-shubetsu">
                            <span><?= h($row['伝票種別']); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existRemarksKubun']): ?>
                        <td class="td-remarks">
                            <span><?= h($row['表示用備考']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="td-denpyo-content">
                        <span><?= h($row['伝票内容']); ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['kigyoCode_', 'kigyoDenpyoNo_', 'masterTankaReflect_'];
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
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_', 'ページ内'); ?>
    </div>
    <div id="descriptionArea_loadMeisai">
        <div>
            <div class="denpyo-sample henpin"></div>
            <span class="denpyo-description">企業にて起票された伝票です</span>
        </div>
        <?php if ($requestData['existHacchuKubun']): ?>
            <div>
                <div class="denpyo-sample">★</div>
                <span class="denpyo-description">通常締後の追加発注の伝票です</span>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

