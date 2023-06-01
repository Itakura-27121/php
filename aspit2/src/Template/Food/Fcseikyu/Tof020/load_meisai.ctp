<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「FC入金入力」の明細画面表示処理のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.4.27  V2A9-72 FC請求の適格請求書対応 新規作成 by 鷺山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="flexbox-flex-start">
        <div id="reflectNyukinZandaka" class="normal-button text-button">入金残額反映</div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="kigyo-name">企業名(E)</td>
                <td class="zandaka">入金予定残額</td>
                <td class="kingaku">入金金額</td>
                <td class="kingaku">振込手数料</td>
                <td class="kingaku">調整金額</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <?php if ($row['締区分'] == 0) { ?>
                        <td class="kigyo-name">
                            <span><?= h($row['企業名']) ?></span>
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?= $this->AspitFood->hidden('hidOwnerKigyoCd_' . $key, ['val' => h($row['FCｵｰﾅｰ企業CD'])]); ?>
                        </td>
                        <td class="nyukin-yotei-gaku">
                            <span class="nyukinZandaka" id="zandaka_<?= $key ?>"><?= number_format(h($row['入金予定残額'] - ($row['入金金額'] + $row['振込手数料'] + $row['調整金額']))) ?></span>
                           <?= $this->AspitFood->hidden('hidZandaka_' . $key, ['class' => 'numeric-9', 'val' => number_format(h($row['入金予定残額']))]); ?>
                        </td>
                        <td class="kingaku">
                            <?= $this->AspitFood->text('nyukinKingaku_' . $key, 11, ['class' => 'numeric-9 nyukinKingaku', 'val' => number_format(h($row['入金金額'])), 'data-zandaka' => h($row['入金予定残額']), 'data-row' => $key]); ?>
                        </td>
                        <td class="kingaku">
                            <?= $this->AspitFood->text('furikomiTesuryo_' . $key, 11, ['class' => 'numeric-9', 'val' => number_format(h($row['振込手数料'])),'data-row' => $key]); ?>
                        </td>
                        <td class="kingaku">
                            <?= $this->AspitFood->text('choseiKingaku_' . $key, 11, ['class' => 'numeric-9', 'val' => number_format(h($row['調整金額'])),'data-row' => $key]); ?>
                        </td>
                    <?php } else { ?>
                        <td class="kigyo-name">
                            <span><?= h($row['企業名']) ?></span>
                        </td>
                        <td class="nyukin-yotei-gaku">
                            <span><?= number_format(h($row['入金予定残額'])) ?></span>
                        </td>
                        <td class="kingaku">
                            <span><?= number_format(h($row['入金金額'])) ?></span>
                        </td>
                        <td class="kingaku">
                            <span><?= number_format(h($row['振込手数料'])) ?></span>
                        </td>
                        <td class="kingaku">
                            <span><?= number_format(h($row['調整金額'])) ?></span>
                        </td>
                    <?php } ?>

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
        $prefixList = ['nyukinKingaku_', 'furikomiTesuryo_', 'choseiKingaku_', 'hidOwnerKigyoCd_', 'hidZandaka_'];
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

