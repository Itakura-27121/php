<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「出荷確定一覧」のスマートフォン用load_meisai.ctp とload_meisai_for_append.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var int           $key
 * @var array         $row
 * @version Rev 19.3.19  No.18_015 軽減税率対応(s-57) 新規作成 by 川村
 * @version Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 23.5.16  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 */
?>
<table id="detailHeaderTable_loadMeisai_<?= h($key); ?>" class="detail-header-table">
    <tr>
        <td class="flexbox-space-between criteria-cell-label">
            <div>
                <div id="commandToggleMeisai_<?= h($key); ?>"
                     class="text-button arrow-right arrow-button"></div>
                <span>伝票番号：<?= h($row['企業伝票番号']); ?></span>
            </div>
            <div class="text-button denpyo-display-button">
                            <span class="link-tjf060" data-kigyo-code="<?= h($row['企業CD']); ?>"
                                  data-denpyo-no="<?= h($row['企業伝票番号']); ?>"
                                  data-juchu-shiiresaki-code="<?= h($row['仕入先CD']); ?>"
                                  data-juchu-eigyosho-code="<?= h($row['受注営業所CD']); ?>">伝票表示</span>
            </div>
        </td>
    </tr>
</table>
<table id="detailTable_loadMeisai_<?= h($key); ?>" class="criteria-table">
    <tbody class="<?= $row['自社伝票番号'] === '新規' ? 'tbody-color-class-henpin' : ''; ?>">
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
                <span><?= h($row['発注区分対象名称']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">マスタ単価反映</td>
        <td class="table-cell-left">
            <?= $this->AspitFood->checkbox('masterTankaReflect_' . $key, [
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
    </tr>
    <tr>
        <td class="criteria-cell-label">マスタ単価差異</td>
        <td class="table-cell-left">
            <span><?= h($row['ﾏｽﾀ単価差異名称']); ?></span>
        </td>
    </tr>
    <?php if (!$requestData['isKigyo']): ?>
        <tr>
            <td class="criteria-cell-label">企業名</td>
            <td class="table-cell-left">
                <span><?= h($row['企業名']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">店舗名</td>
        <td class="table-cell-left">
            <span><?= h($row['店舗名']); ?></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">部門名</td>
        <td class="table-cell-left">
            <span><?= h($row['部門名']); ?></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">区分</td>
        <td class="table-cell-left">
            <span><?= h($row['伝票区分名称']); ?></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label"><?= h($requestData['replaceNouhinDate']); ?></td>
        <td class="table-cell-left">
            <span><?= h($row['出荷日'] > '' ? date_create($row['出荷日'])->format('m/d') : ''); ?></span>
        </td>
    </tr>
    <?php if ($requestData['display_taxExcluded']): ?>
        <tr>
            <td class="criteria-cell-label">出荷金額(税抜)</td>
            <td class="table-cell-right">
                <span><?= h($row['taxExcluded']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['display_uchizeiIncluded']): ?>
        <tr>
            <td class="criteria-cell-label">出荷金額(内税込)</td>
            <td class="table-cell-right">
                <span><?= h($row['uchizeiIncluded']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['display_taxIncluded']): ?>
        <tr>
            <td class="criteria-cell-label">出荷金額(税込)</td>
            <td class="table-cell-right">
                <span><?= h($row['taxIncluded']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['isKigyo']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">仕入先名</td>
            <td class="table-cell-left">
                <span><?= h($row['仕入先名']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['isChoai']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">受注仕入先名</td>
            <td class="table-cell-left">
                <span><?= h($row['仕入先名']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existExpectEigyosho']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">営業所名</td>
            <td class="table-cell-left">
                <span><?= h($row['営業所名']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existSummaryKubun']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">摘要</td>
            <td class="table-cell-left">
                <span><?= h($row['摘要名称']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existPickingDate']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">ﾋﾟｯｷﾝｸﾞ日</td>
            <td class="table-cell-left">
                <span><?= h($row['ﾋﾟｯｷﾝｸﾞ日'] > '' ? date_create($row['ﾋﾟｯｷﾝｸﾞ日'])->format('m/d') : ''); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="display-none">
        <td class="criteria-cell-label-search">配送ﾊﾟﾀｰﾝ名</td>
        <td class="table-cell-left">
            <span><?= h($row['配送ﾊﾟﾀｰﾝ名']); ?></span>
        </td>
    </tr>
    <tr class="display-none">
        <td class="criteria-cell-label-search">自社伝票番号</td>
        <td class="<?= $row['自社伝票番号'] === '新規' ? 'table-cell-left' : 'table-cell-right'; ?>">
            <span><?= h($row['自社伝票番号']); ?></span>
        </td>
    </tr>
    <?php if ($requestData['existUseSoftMerit']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">発注書兼納品書No.</td>
            <td class="table-cell-left">
                <span><?= h($row['発注書兼納品書番号名称']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="display-none">
        <td class="criteria-cell-label-search">伝票起票</td>
        <td class="table-cell-left">
            <span><?= h($row['伝票起票']); ?></span>
        </td>
    </tr>
    <?php if ($requestData['existChoai']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">帳合先名</td>
            <td class="table-cell-left">
                <span><?= h($row['帳合先名']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existDenpyoShubetsu']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">伝票種別</td>
            <td class="table-cell-left">
                <span><?= h($row['伝票種別']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['existRemarksKubun']): ?>
        <tr class="display-none">
            <td class="criteria-cell-label-search">備考</td>
            <td class="table-cell-left">
                <span><?= h($row['表示用備考']); ?></span>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="display-none">
        <td class="criteria-cell-label-search">伝票内容</td>
        <td class="table-cell-left">
            <span><?= h($row['伝票内容']); ?></span>
        </td>
    </tr>
    </tbody>
</table>
