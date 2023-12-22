<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の商品情報選択明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_loadLayerShohinInfoMeisai', 'type' => 'post']); ?>
    <div id="paginationArea_loadLayerShohinInfoMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadLayerShohinInfoMeisai_'); ?>
    </div>
    <div id="layerContainer_loadLayerShohinInfoMeisai">
        <table id="detailTable_loadLayerShohinInfoMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="makerName">メーカー名</td>
                <td class="shohinName">商品名称</td>
                <td class="detail">詳細</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="makerName">
                        <span class="link-text name-link" id="codeLink<?= h($key) ?>"><?= h($row['メーカー名']) ?></span>
                    </td>
                    <td class="shohinName">
                        <span class="link-text name-link" id="codeLink<?= h($key) ?>"><?= h($row['商品名']) ?></span>
                    </td>
                    <td class="detail">
                        <div class="text-button input-button normal-color-button">詳細</div>
                    </td>
                    <?= $this->AspitFood->hidden('shohinInfoGyoshaCode_' . $key, ['val' => $row['商品情報業者CD']]); ?>
                    <?= $this->AspitFood->hidden('shohinName_' . $key, ['val' => $row['商品名']]); ?>
                    <?= $this->AspitFood->hidden('makerCode_' . $key, ['val' => $row['メーカーコード']]); ?>
                    <?= $this->AspitFood->hidden('makerPrivateCode_' . $key, ['val' => $row['メーカープライベートコード']]); ?>
                    <?= $this->AspitFood->hidden('janCode_' . $key, ['val' => $row['共通商品コード']]); ?>
                    <?= $this->AspitFood->hidden('fdbFlg_loadLayerShohinInfoSelect_' . $key, ['val' => $row['FDBFLG']]); ?>
                    <?= $this->AspitFood->hidden('hideQualityFlg_' . $key, ['val' => $row['品質非公開ﾌﾗｸﾞ']]); ?>
                    <?= $this->AspitFood->hidden('hidePriceFlg_' . $key, ['val' => $row['価格非公開ﾌﾗｸﾞ']]); ?>
                    <?= $this->AspitFood->hidden('itfCode_loadLayerShohinInfoSelect_' . $key, ['val' => $row['ITFコード']]); ?>
                    <?= $this->AspitFood->hidden('itfName_loadLayerShohinInfoSelect_' . $key, ['val' => $row['ITF_Name']]); ?>
                    <?= $this->AspitFood->hidden('kigyoRelationFlg_loadLayerShohinInfoSelect_' . $key, ['val' => $row['企業登録ﾌﾗｸﾞ']]); ?>
                    <?= $this->AspitFood->hidden('key_loadLayerShohinInfoSelect', ['val' => $key]); ?>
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
<input type="hidden" id="resultCode_loadMeisai_loadLayerShohinInfoSelect" value="<?= h($resultCode) ?>"/>
