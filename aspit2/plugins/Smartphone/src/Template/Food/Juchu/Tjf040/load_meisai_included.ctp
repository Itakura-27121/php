<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「未出荷一覧」のスマートフォン用load_meisai.ctp とload_meisai_for_append.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var int           $key
 * @var array         $row
 * @version Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 * @version Rev 23.5.12 V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 23.12.28 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 */
?>
<table id="denpyoMeisaiTable_<?= h($key); ?>" class="denpyo-meisai-table criteria-table">
    <thead>
    <tr>
        <td class="criteria-cell-label" colspan="2">
            <div class="flexbox-space-between">
                <div>
                    <div id="commandToggleMeisai_<?= h($key); ?>"
                         class="text-button arrow-right arrow-button"></div>
                    <span>伝票番号：<?= h($row['伝票番号']); ?></span>
                </div>
                <div class="text-button denpyo-display-button">
                            <span class="link-tjf060" data-kigyo-code="<?= h($row['企業CD']); ?>"
                                  data-denpyo-no="<?= h($row['伝票番号']); ?>"
                                  data-juchu-shiiresaki-code="<?= h($row['業者CD']); ?>"
                                  data-juchu-eigyosho-code="<?= h($row['受注営業所CD']); ?>">伝票表示</span>
                </div>
            </div>
        </td>
    </tr>
    </thead>
    <tbody
        class="<?= ($row['売上日'] <= $row['買掛締日']) ? 'tbody-color-class-kaikake-shime' : (($row['自社伝票番号'] === '新規') ? 'tbody-color-class-henpin' : ''); ?>">
    <?php if ($requestData['existHacchuNoDesignation']): ?>
        <tr>
            <td class="criteria-cell-label">発注NO</td>
            <td class="table-cell-left">
                <?= h($row['発注NO']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existHacchuKubun']): ?>
        <tr>
            <td class="criteria-cell-label">発注区分対象</td>
            <td class="table-cell-left">
                <?= h($row['発注区分対象名称']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">出荷確定</td>
        <td class="table-cell-left">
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
    </tr>
    <tr>
        <td class="criteria-cell-label">マスタ単価差異</td>
        <td class="table-cell-left">
            <?= h($row['ﾏｽﾀ単価差異名称']); ?>
        </td>
    </tr>
    <?php if (!$requestData['isKigyo']): ?>
        <tr>
            <td class="criteria-cell-label">企業名</td>
            <td class="table-cell-left">
                <?= h($row['企業名']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">店舗名</td>
        <td class="table-cell-left">
            <?= h($row['店舗名']); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">部門名</td>
        <td class="table-cell-left">
            <?= h($row['部門名']); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">区分</td>
        <td class="table-cell-left">
            <?= h($row['伝票区分名称']); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label"><?= h($requestData['replaceNouhinDate']); ?></td>
        <td class="table-cell-left">
            <?= h($row['出荷日'] > '' ? date_create($row['出荷日'])->format('m/d') : ''); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">受注日</td>
        <td class="table-cell-left">
            <?= h($row['受注日'] > '' ? date_create($row['受注日'])->format('m/d') : ''); ?>
        </td>
    </tr>
    <?php if ($requestData['display_taxExcluded']): ?>
        <tr>
            <td class="criteria-cell-label">受注金額(税抜)</td>
            <td class=" table-cell-right">
                <?= h($row['taxExcluded']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['display_uchizeiIncluded']): ?>
        <tr>
            <td class="criteria-cell-label">受注金額(内税込)</td>
            <td class=" table-cell-right">
                <?= h($row['uchizeiIncluded']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['display_taxIncluded']): ?>
        <tr>
            <td class="criteria-cell-label">受注金額(税込)</td>
            <td class=" table-cell-right">
                <?= h($row['taxIncluded']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['isKigyo']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">仕入先名</td>
            <td class="table-cell-left">
                <?= h($row['仕入先名']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['isChoai']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">受注仕入先名</td>
            <td class="table-cell-left">
                <?= h($row['仕入先名']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existExpectEigyosho']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">営業所名</td>
            <td class="table-cell-left">
                <?= h($row['営業所名']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existSummaryKubun']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">摘要</td>
            <td class="table-cell-left">
                <?= h($row['摘要']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="display-none">
        <td class="criteria-cell-label-search">配送ﾊﾟﾀｰﾝ名</td>
        <td class="table-cell-left">
            <?= h($row['配送ﾊﾟﾀｰﾝ名']); ?>
        </td>
    </tr>
    <tr class="display-none">
        <td class="criteria-cell-label-search">自社伝票番号</td>
        <td class="table-cell-left">
            <?= h($row['自社伝票番号']); ?>
        </td>
    </tr>
    <?php if ($requestData['existUseSoftMerit']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">発注書兼納品書No.</td>
            <td class="table-cell-left">
                <?= h($row['発注書兼納品書番号名称']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existPickingDate']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">ピッキング日</td>
            <td class="table-cell-left">
                <?= h($row['ﾋﾟｯｷﾝｸﾞ日'] > '' ? date_create($row['ﾋﾟｯｷﾝｸﾞ日'])->format('m/d') : ''); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="display-none">
        <td class="criteria-cell-label-search">伝票起票</td>
        <td class="table-cell-left">
            <?= h($row['伝票起票']); ?>
        </td>
    </tr>
    <?php if ($requestData['existChoai']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">帳合先名</td>
            <td class="table-cell-left">
                <?= h($row['帳合先名']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existDenpyoShubetsu']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">伝票種別</td>
            <td class="table-cell-left">
                <?= h($row['伝票種別']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existRemarksKubun']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">備考</td>
            <td class="table-cell-left">
                <?= h($row['備考']); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="display-none">
        <td class="criteria-cell-label-search">伝票内容</td>
        <td class="table-cell-left">
            <?= h($row['伝票内容']); ?>
        </td>
    </tr>
    </tbody>
</table>
