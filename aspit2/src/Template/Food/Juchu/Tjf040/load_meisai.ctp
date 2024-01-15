<?php
//インポート
use App\Common\Item\PagingItem;
use App\Controller\Food\Juchu\Item\Tjf040Define;
use App\View\AspitFoodView;

/**
 * 「未出荷一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 19.3.25  No.18_015 軽減税率対応 s-57 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.3.25  No.18_015 軽減税率対応 s-57 コードレビュー修正 by 吉村
 * @version  Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 * @varsion  Rev 23.5.12  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.28 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 */

$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";
?>

<?php if ($pagingData->total > 0): ?>
    <?php if ($requestData['existIsanData']): ?>
        <div>違算が発生するため出荷確定できなかった伝票が存在します。</div>
    <?php endif; ?>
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
                <td class="td-shukka-fixed">出荷<br/>確定</td>
                <?php if ($requestData['isKigyo']): ?>
                    <td class="td-name">仕入先名</td>
                <?php endif; ?>
                <?php if ($requestData['isChoai']): ?>
                    <td class="td-name">受注仕入先名</td>
                <?php endif; ?>
                <?php if ($requestData['existExpectEigyosho']): ?>
                    <td class="td-eigyosho-name">営業所名</td>
                <?php endif; ?>
                <td class="td-master-tanka-different">ﾏｽﾀとの<br/>単価差異</td>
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
                    <td class="td-money">受注金額<br/>(税抜)</td>
                <?php endif; ?>
                <?php if ($requestData['display_uchizeiIncluded']): ?>
                    <td class="td-money">受注金額<br/>(内税込)</td>
                <?php endif; ?>
                <?php if ($requestData['display_taxIncluded']): ?>
                    <td class="td-money">受注金額<br/>(税込)</td>
                <?php endif; ?>
                <td class="td-date">受注日</td>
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
                <tr class="<?= Tjf040Define::getColorClassForMeisaiRow($row['売上日'], $row['買掛締日'], $row['自社伝票番号']); ?>">
                    <?php if ($requestData['existHacchuKubun']): ?>
                        <td class="td-hacchu-kubun">
                            <?= h($row['発注区分対象名称']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-shukka-fixed">
                        <?php if ($row['isDisabled']): //更新対象の伝票 ?>
                            <?php /* 「？」アイコン表示 */ ?>
                            <div class="description"><?= $this->AspitFood->questionIcon(['gray' => true]) ?>
                                <input type="hidden" class="id" value="description_questionIcon">
                            </div>
                        <?php elseif (!$row['伝票明細入力必須ﾌﾗｸﾞ']): ?>
                            <?=
                            $this->AspitFood->checkbox('shukkaFixedFlag_' . $key, [
                                'class'   => 'check',
                                'checked' => $row['出荷確定ﾌﾗｸﾞ']
                            ]);
                            ?>
                            <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['val' => $row['企業CD']]); ?>
                            <?= $this->AspitFood->hidden('shiiresakiCode_' . $key, ['val' => $row['業者CD']]); ?>
                            <?= $this->AspitFood->hidden('denpyoNo_' . $key, ['val' => $row['伝票番号']]); ?>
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
                            <?= h($row['営業所名']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-master-tanka-different">
                        <?= h($row['ﾏｽﾀ単価差異名称']); ?>
                    </td>
                    <?php if ($requestData['existSummaryKubun']): ?>
                        <td class="td-summary">
                            <?= h($row['摘要']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existUseSoftMerit']): ?>
                        <td class="td-number">
                            <?= h($row['発注書兼納品書番号名称']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-number">
                        <span class="link-text link-tjf060" data-kigyo-code="<?= h($row['企業CD']); ?>"
                              data-denpyo-no="<?= h($row['伝票番号']); ?>"
                              data-juchu-shiiresaki-code="<?= h($row['業者CD']); ?>"
                              data-juchu-eigyosho-code="<?= h($row['受注営業所CD']); ?>"><?= h($row['伝票番号']); ?></span>
                    </td>
                    <?php if ($requestData['existHacchuNoDesignation']): ?>
                        <td class="td-number">
                            <?= h($row['発注NO']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-kubun">
                        <?= h($row['伝票区分名称']); ?>
                    </td>
                    <td class="td-date">
                        <?= h($row['出荷日'] > '' ? date_create($row['出荷日'])->format('m/d') : ''); ?>
                    </td>
                    <?php if ($requestData['existPickingDate']): ?>
                        <td class="td-picking-date">
                            <?= h($row['ﾋﾟｯｷﾝｸﾞ日'] > '' ? date_create($row['ﾋﾟｯｷﾝｸﾞ日'])->format('m/d') : ''); ?>
                        </td>
                    <?php endif; ?>
                    <?php if (!$requestData['isKigyo']): ?>
                        <td class="td-name">
                            <?= h($row['企業名']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-name">
                        <?= h($row['店舗名']); ?>
                    </td>
                    <td class="td-name">
                        <?= h($row['部門名']); ?>
                    </td>
                    <td class="td-delivery-pattern-name">
                        <?= h($row['配送ﾊﾟﾀｰﾝ名']); ?>
                    </td>
                    <?php if ($requestData['display_taxExcluded']): ?>
                        <td class="td-money">
                            <?= h($row['taxExcluded']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['display_uchizeiIncluded']): ?>
                        <td class="td-money">
                            <?= h($row['uchizeiIncluded']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['display_taxIncluded']): ?>
                        <td class="td-money">
                            <?= h($row['taxIncluded']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-date">
                        <?= h($row['受注日'] > '' ? date_create($row['受注日'])->format('m/d') : ''); ?>
                    </td>
                    <td class="<?= Tjf040Define::getTableCellClassForJishaDenpyoNumber($row['自社伝票番号']); ?>">
                        <?= h($row['自社伝票番号']); ?>
                    </td>
                    <td class="td-denpyo-issuance">
                        <?= h($row['伝票起票']); ?>
                    </td>
                    <?php if ($requestData['existChoai']): ?>
                        <td class="td-name">
                            <?= h($row['帳合先名']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existDenpyoShubetsu']): ?>
                        <td class="td-denpyo-shubetsu">
                            <?= h($row['伝票種別']); ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['existRemarksKubun']): ?>
                        <td class="td-remarks">
                            <?= h($row['備考']); ?>
                        </td>
                    <?php endif; ?>
                    <td class="td-denpyo-content">
                        <?= h($row['伝票内容']); ?>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['kigyoCode_', 'denpyoNo_', 'shukkaFixedFlag_'];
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
        <?php if ($requestData['existRequired']): ?>
            <div id="descriptionLabel_loadMeisai">出荷明細備考の入力が必須で、備考入力されていない食材が含まれる伝票は一括出荷確定できません</div>
        <?php endif; ?>
        <div>
            <div class="denpyo-sample kaikake-shime"></div>
            <span class="denpyo-description">企業にて買掛締済の伝票です</span>
        </div>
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

