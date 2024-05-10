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
 * @var array         $automaticCalculationShokuzai
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 白水
 */

/**
 * フォーマット処理
 *
 * @param string|null $value    フォーマットする数値
 * @param int         $decimals 小数点以下の桁数
 * @return string フォーマット文字列
 */
function numberFormat(?string $value, int $decimals): string
{
    if ($value === '' || $value === null) {
        return '';
    } else if (!preg_match('/^\d+\.?\d*|\.\d+$/', $value)) {
        return $value;
    } else if ($decimals === 0) {
        //「number_format_trim_zero」の引数[$decimals]に0を渡すと整数部の末尾0が消えるバグがあるため回避。
        return number_format($value, $decimals);
    } else {
        return number_format_trim_zero($value, $decimals);
    }
}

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
            <?php foreach ($pagingData->data as $key => $row):
                // 自動計算が可能か判断する
                $checkAutomaticCalculation = false;
                foreach ($automaticCalculationShokuzai as $keys => $rows) {
                    if (
                        $rows['企業CD'] === $row['企業CD'] &&
                        $rows['企業食材CD'] === $row['企業食材CD'] &&
                        $rows['業者CD'] === $row['業者CD'] &&
                        $rows['業者食材CD'] === $row['業者食材CD']
                    ) {
                        $checkAutomaticCalculation = true;
                    }
                }
                ?>
                <tr class="row shokuzai-cell-<?= $row['不一致フラグ'] === '0' ? 'normal' : 'unused' ?>">
                    <td class="table-cell-center">
                        <?= $this->AspitFood->checkbox('selection', ['id' => 'selection_' . $key, 'disabled' => $checkAutomaticCalculation === true ? '' : 'disabled']); ?>
                    </td>
                    <td class="table-cell-left"><?= h($row['企業食材CD']) ?></td>
                    <td class="table-cell-left"><?= h($row['企業食材名称']) ?></td>
                    <td class="table-cell-left"><?= h($row['業者食材CD']) ?></td>
                    <td class="table-cell-left"><?= h($row['業者食材名称']) ?></td>
                    <td class="table-cell-left"><?= h($row['仕入先名']) ?></td>
                    <td class="table-cell-right"><?= h(numberFormat($row['調理倍率'], 0)) ?></td>
                    <td class="table-cell-left"><?= h($row['単価単位']) ?></td>
                    <td class="table-cell-left"><?= h($row['計算単位']) ?></td>
                    <td>
                        <?php if ($checkAutomaticCalculation): ?>
                            <?= $this->AspitFood->text('conversionMagnification_' . $key, 11, ['class' => 'conversion-magnification numeric-11', 'val' => numberFormat($row['変換倍率'], 4)]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('conversionMagnification_' . $key, ['class' => 'conversion-magnification', 'val' => numberFormat($row['変換倍率'], 4)]); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($checkAutomaticCalculation): ?>
                            <?= $this->AspitFood->text('conversionFactor_' . $key, 10, ['id' => 'conversionFactor_' . $key, 'class' => 'conversion-factor numeric-10', 'val' => numberFormat($row['換算係数'], 3)]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('conversionFactor_' . $key, ['id' => 'conversionFactor_' . $key, 'class' => 'conversion-factor', 'val' => numberFormat($row['換算係数'], 3)]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="table-cell-left"><?= h($row['調理単位']) ?></td>
                    <td class="table-cell-left"><?= h(numberFormat($row['カロリー_表示'], 0)) ?></td>
                    <td><?= $this->AspitFood->text('calories_' . $key, 10, ['id' => 'calories_' . $key, 'class' => 'calories numeric-10', 'val' => numberFormat($row['カロリー_計算'], 3)]); ?></td>
                    <td class="table-cell-left"><?= h(numberFormat($row['たんぱく質_表示'], 3)) ?></td>
                    <td><?= $this->AspitFood->text('protein_' . $key, 10, ['id' => 'protein_' . $key, 'class' => 'protein numeric-10', 'val' => numberFormat($row['たんぱく質_計算'], 3)]); ?></td>
                    <td class="table-cell-left"><?= h(numberFormat($row['脂質_表示'], 3)) ?></td>
                    <td><?= $this->AspitFood->text('lipid_' . $key, 10, ['id' => 'lipid_' . $key, 'class' => 'lipid numeric-10', 'val' => numberFormat($row['脂質_計算'], 3)]); ?></td>
                    <td class="table-cell-left"><?= h(numberFormat($row['炭水化物_表示'], 3)) ?></td>
                    <td><?= $this->AspitFood->text('carbohydrates_' . $key, 10, ['id' => 'carbohydrates_' . $key, 'class' => 'carbohydrates numeric-10', 'val' => numberFormat($row['炭水化物_計算'], 3)]); ?></td>
                    <td class="table-cell-left"><?= h(numberFormat($row['ナトリウム_表示'], 3)) ?></td>
                    <td><?= $this->AspitFood->text('sodium_' . $key, 10, ['id' => 'sodium_' . $key, 'class' => 'sodium numeric-10', 'val' => numberFormat($row['ナトリウム_計算'], 3)]); ?></td>
                    <td class="table-cell-left"><?= h(numberFormat($row['食塩相当量_表示'], 1)) ?></td>
                    <td><?= $this->AspitFood->text('saltEquivalent_' . $key, 10, ['id' => 'saltEquivalent_' . $key, 'class' => 'saltEquivalent numeric-10', 'val' => numberFormat($row['食塩相当量_計算'], 3)]); ?></td>
                    <?= $this->AspitFood->hidden('kigyoShokuzaiCode_' . $key, ['id' => 'kigyoShokuzaiCode_' . $key, 'val' => $row['企業食材CD']]); ?>
                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['id' => 'shiiresakiShokuzaiCode_' . $key, 'val' => $row['業者食材CD']]); ?>
                    <?= $this->AspitFood->hidden('shiiresakiCode_' . $key, ['id' => 'shiiresakiCode_' . $key, 'val' => $row['業者CD']]); ?>
                    <?= $this->AspitFood->hidden('makerCode_' . $key, ['id' => 'makerCode_' . $key, 'val' => $row['メーカーコード']]); ?>
                    <?= $this->AspitFood->hidden('privateCode_' . $key, ['id' => 'privateCode_' . $key, 'val' => $row['メーカープライベートコード']]); ?>
                    <?= $this->AspitFood->hidden('commonCode_' . $key, ['id' => 'commonCode_' . $key, 'val' => $row['共通商品コード']]); ?>
                    <?= $this->AspitFood->hidden('calories_forCalculation_' . $key, ['class' => 'calories-for-calculation', 'val' => $row['カロリー_計算用']]); ?>
                    <?= $this->AspitFood->hidden('protein_forCalculation_' . $key, ['class' => 'protein-for-calculation', 'val' => $row['たんぱく質_計算用']]); ?>
                    <?= $this->AspitFood->hidden('lipid_forCalculation_' . $key, ['class' => 'lipid-for-calculation', 'val' => $row['脂質_計算用']]); ?>
                    <?= $this->AspitFood->hidden('carbohydrates_forCalculation_' . $key, ['class' => 'carbohydrates-for-calculation', 'val' => $row['炭水化物_計算用']]); ?>
                    <?= $this->AspitFood->hidden('sodium_forCalculation_' . $key, ['class' => 'sodium-for-calculation', 'val' => $row['ナトリウム_計算用']]); ?>
                    <?= $this->AspitFood->hidden('saltEquivalent_forCalculation_' . $key, ['class' => 'saltEquivalent-for-calculation', 'val' => $row['食塩相当量_計算用']]); ?>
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
        $prefixList = ['conversionMagnification_', 'conversionFactor_', 'calories_', 'protein_', 'lipid_', 'carbohydrates_', 'sodium_', 'saltEquivalent_',
            'kigyoShokuzaiCode_', 'shiiresakiShokuzaiCode_', 'shiiresakiCode_', 'makerCode_', 'privateCode_', 'commonCode_',
            'calories_forCalculation_', 'protein_forCalculation_', 'lipid_forCalculation_', 'carbohydrates_forCalculation_', 'sodium_forCalculation_', 'saltEquivalent_forCalculation_'];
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

