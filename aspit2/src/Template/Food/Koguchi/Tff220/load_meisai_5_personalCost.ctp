<?php
//インポート
use App\Controller\Food\Koguchi\Item\Tff220Define;
use App\View\AspitFoodView;

/**
 * 「売上予算シミュレータ」の明細画面の人件費概算入力表部品のCTPファイル。
 * ※load_meisai.ctp から include される。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var array         $requestData
 * @var string        $yosanShoninStatus
 * @var array         $monthYosanData
 * @var array         $personalCostData
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
?>

<div id="detailArea_personalCost">
    <table id="personalCostTable" class="detail-table">
        <thead>
        <tr>
            <td class="simulator-header" colspan="7">
                <div>人件費概算入力表</div>
            </td>
        </tr>
        <tr>
            <td class="date-type"><?= h($requestData['personalCostInputType'] === '1' ? '曜日' : ''); ?></td>
            <td class="person-count">人数</td>
            <td class="cost-by-hour">平均時給</td>
            <td class="date-count">日数</td>
            <td class="average-time">平均時間</td>
            <td class="cost-by-date">1日あたりの金額</td>
            <td class="calculate-cost">概算金額</td>
        </tr>
        <tbody>
        <?php
        $index = 0;
        $totalCostByDay = 0;
        $totalKingaku = 0;
        ?>
        <?php foreach ($personalCostData as $key => $row): ?>
            <?php
            $dayOfWeekClass = '';
            if ($key === '日') {
                $dayOfWeekClass = 'label-sunday';
            } elseif ($key === '土') {
                $dayOfWeekClass = 'label-saturday';
            }
            $index++;
            $totalCostByDay += (int)$row['1日あたりの金額'];
            $totalKingaku += (int)$row['概算金額'];
            ?>
            <tr data-index="<?= h($index) ?>">
                <td class="date-type table-cell-center">
                                <span class="<?= h($dayOfWeekClass) ?>">
                                    <?= h($key); ?>
                                    <?= $this->AspitFood->hidden('rowKubun', ['id' => "personalCost_rowKubun_$index", 'value' => $row['行区分']]) ?>
                                </span>
                </td>
                <td class="person-count">
                    <?php if ($yosanShoninStatus !== '2'): ?>
                        <?= $this->AspitFood->text('personalCount', 5,
                            ['id'             => "personalCost_personalCount_$index",
                             'class'          => 'validate-target numeric-5',
                             'value'          => h(Tff220Define::formatNumber($row['人数'])),
                             'data-item-name' => '人数',
                             'data-int-digit' => '4',
                             'data-dec-digit' => '0',
                             'data-not-minus' => '1']); ?>
                    <?php else: ?>
                        <span><?= h(Tff220Define::formatNumber($row['人数'])) ?></span>
                        <?= $this->AspitFood->hidden('personalCount', ['id' => "personalCost_personalCount_$index", 'value' => h(Tff220Define::formatNumber($row['人数']))]); ?>
                    <?php endif; ?>
                    人
                </td>
                <td class="cost-by-hour">
                    <?php if ($yosanShoninStatus !== '2'): ?>
                        <?= $this->AspitFood->text('costByHour', 6,
                            ['id'             => "personalCost_costByHour_$index",
                             'class'          => 'validate-target numeric-6',
                             'value'          => h(Tff220Define::formatNumber($row['平均時給'])),
                             'data-item-name' => '平均時給',
                             'data-int-digit' => '5',
                             'data-dec-digit' => '0',
                             'data-not-minus' => '1']); ?>
                    <?php else: ?>
                        <span><?= h(Tff220Define::formatNumber($row['平均時給'])) ?></span>
                        <?= $this->AspitFood->hidden('costByHour', ['id' => "personalCost_costByHour_$index", 'value' => h(Tff220Define::formatNumber($row['平均時給']))]); ?>
                    <?php endif; ?>
                    円
                </td>
                <td class="date-count table-cell-right">
                    <?= h($row['日数']); ?>
                    <?= $this->AspitFood->hidden('dateCount',
                        ['id' => "personalCost_dateCount_$index", 'value' => h($row['日数'])]); ?>
                </td>
                <td class="average-time">
                    <?php if ($yosanShoninStatus !== '2'): ?>
                        <?= $this->AspitFood->text('averageTime', 5,
                            ['id'             => "personalCost_averageTime_$index",
                             'class'          => 'validate-target numeric-5',
                             'value'          => h($row['平均時間']),
                             'data-item-name' => '平均時間',
                             'data-int-digit' => '2',
                             'data-dec-digit' => '2',
                             'data-not-minus' => '1']); ?>
                    <?php else: ?>
                        <span><?= h($row['平均時間']) ?></span>
                        <?= $this->AspitFood->hidden('averageTime', ['id' => "personalCost_averageTime_$index", 'value' => h($row['平均時間'])]); ?>
                    <?php endif; ?>
                    時間
                </td>
                <td class="cost-by-date table-cell-right">
                    ￥<span data-cell-name="costByDay"><?= h(Tff220Define::formatNumber($row['1日あたりの金額'])); ?></span>
                    <?= $this->AspitFood->hidden('costByDay',
                        ['id' => "personalCost_costByDay_$index", 'value' => h($row['1日あたりの金額'])]); ?>
                </td>
                <td class="calculate-cost table-cell-right">
                    ￥<span data-cell-name="kingaku"><?= h(Tff220Define::formatNumber($row['概算金額'])); ?></span>
                    <?= $this->AspitFood->hidden('kingaku',
                        ['id' => "personalCost_kingaku_$index", 'value' => h($row['概算金額'])]); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td class="table-margin-cell" colspan="4"></td>
            <td class="total-label">合計</td>
            <td class="cost-by-date table-cell-right">
                ￥<span id="totalCostByDay"><?= h(Tff220Define::formatNumber($totalCostByDay)) ?></span>
            </td>
            <td class="calculate-cost table-cell-right">
                ￥<span id="totalKingaku"><?= h(Tff220Define::formatNumber($totalKingaku)) ?></span>
            </td>
        </tr>
        </tbody>
    </table>
</div>