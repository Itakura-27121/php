<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「栄養成分計算マスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 白水
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="divSearchFrame">
        <label class="cell_field shokuzai-cell-unused"></label><span class="cell_span">：&nbsp;&nbsp; 前回登録時の計算単位が現在の計算単位と異なる食材</span>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div class="flexbox-flex-start">
        <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
        <div id="automaticCalculation" class="toggle-checkbox-button text-button">自動計算</div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td rowspan="2" class="check table-cell-center" data-row="選択">
                    選択
                </td>
                <td rowspan="2" class="">企業食材ｺｰﾄﾞ</td>
                <td rowspan="2">企業食材名称</td>
                <td rowspan="2">仕入先食材ｺｰﾄﾞ</td>
                <td rowspan="2">仕入先食材名称</td>
                <td rowspan="2">仕入先名</td>
                <td rowspan="2">調理倍率</td>
                <td rowspan="2">単価単位</td>
                <td rowspan="2">計算単位</td>
                <td rowspan="2" class="description">
                    変換倍率
                    <input type="hidden" class="id" value="description_conversionMagnification">
                </td>
                <td rowspan="2" class="description">
                    換算係数
                    <input type="hidden" class="id" value="description_conversionFactor">
                </td>
                <td rowspan="2">調理単位</td>
                <td colspan="2">カロリー(kcal)</td>
                <td colspan="2">たんぱく質(g)</td>
                <td colspan="2">脂質(g)</td>
                <td colspan="2">炭水化物(g)</td>
                <td colspan="2">ナトリウム(mg)</td>
                <td colspan="2">食塩相当量(g)</td>
            </tr>
            <tr>
                <td>表示</td>
                <td>計算</td>
                <td>表示</td>
                <td>計算</td>
                <td>表示</td>
                <td>計算</td>
                <td>表示</td>
                <td>計算</td>
                <td>表示</td>
                <td>計算</td>
                <td>表示</td>
                <td>計算</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="row shokuzai-cell-normal">
                    <td class="table-cell-center">
                        <?= $this->AspitFood->checkbox('selection', ['id' => 'selection_' . $key]); ?>
                    </td>
                    <td class="table-cell-left">1</td>
                    <td class="table-cell-left">食材１</td>
                    <td class="table-cell-left">10</td>
                    <td class="table-cell-left">業者食材１</td>
                    <td class="table-cell-left">テスト仕入れ先1</td>
                    <td class="table-cell-right">1</td>
                    <td class="table-cell-left">袋</td>
                    <td class="table-cell-left">１００ｇあたり</td>
                    <td><?= $this->AspitFood->text('conversionMagnification', 11, ['id' => 'conversionMagnification_' . $key, 'class' => '', 'val' => '']); ?></td>
                    <td><?= $this->AspitFood->text('conversionFactor', 10, ['id' => 'conversionFactor_' . $key, 'class' => '', 'val' => '']); ?></td>
                    <td class="table-cell-left">個</td>
                    <td class="table-cell-left">50</td>
                    <td><?= $this->AspitFood->text('calories', 10, ['id' => 'calories_' . $key, 'val' => '']); ?></td>
                    <?= $this->AspitFood->hidden('calories_forCalculation', ['val' => '1']); ?>
                    <td class="table-cell-left">150</td>
                    <td><?= $this->AspitFood->text('protein', 10, ['id' => 'protein_' . $key, 'val' => '']); ?></td>
                    <?= $this->AspitFood->hidden('protein_forCalculation', ['val' => '2']); ?>
                    <td class="table-cell-left">50</td>
                    <td><?= $this->AspitFood->text('lipid', 10, ['id' => 'lipid_' . $key, 'val' => '']); ?></td>
                    <?= $this->AspitFood->hidden('lipid_forCalculation', ['val' => '3']); ?>
                    <td class="table-cell-left">10</td>
                    <td><?= $this->AspitFood->text('carbohydrates', 10, ['id' => 'carbohydrates_' . $key, 'val' => '']); ?></td>
                    <?= $this->AspitFood->hidden('carbohydrates_forCalculation', ['val' => '4']); ?>
                    <td class="table-cell-left">110</td>
                    <td><?= $this->AspitFood->text('sodium', 10, ['id' => 'sodium_' . $key, 'val' => '']); ?></td>
                    <?= $this->AspitFood->hidden('sodium_forCalculation', ['val' => '5']); ?>
                    <td class="table-cell-left">50</td>
                    <td><?= $this->AspitFood->text('saltEquivalent', 10, ['id' => 'saltEquivalent_' . $key, 'val' => '']); ?></td>
                    <?= $this->AspitFood->hidden('saltEquivalent_forCalculation', ['val' => '6']); ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('selectCount', ['val' => count($pagingData->data)]); ?>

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

