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
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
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
                <td colspan="2">ナトリウム(g)</td>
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
                <tr class="shokuzai-cell-normal">
                    <td class="check table-cell-center">
                        <?= $this->AspitFood->checkbox('display_taxExcluded', ['checked' =>'' ]); ?>
                    </td>
                    <td class="table-cell-">1</td>
                    <td class="table-cell-">食材１</td>
                    <td class="table-cell-">10</td>
                    <td class="table-cell-">業者食材１</td>
                    <td class="table-cell-">テスト仕入れ先1</td>
                    <td class="table-cell-">1</td>
                    <td class="table-cell-">袋</td>
                    <td class="table-cell-">１００ｇあたり</td>
                    <td class="table-cell-"><input type="text"  name="1" class="alphabet"  maxlength="11" value=""></td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
                    <td class="table-cell-">個</td>
                    <td class="table-cell-" style="text-align: center;">50</td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
                    <td class="table-cell-" style="text-align: center;">150</td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
                    <td class="table-cell-" style="text-align: center;">50</td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
                    <td class="table-cell-" style="text-align: center;">10</td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
                    <td class="table-cell-" style="text-align: center;">110</td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
                    <td class="table-cell-" style="text-align: center;">50</td>
                    <td class="table-cell-"><input type="text"  name="" class="alphabet"  maxlength="10" value=""></td>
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
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

