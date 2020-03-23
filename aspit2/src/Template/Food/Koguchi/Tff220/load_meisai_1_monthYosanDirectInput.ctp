<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Koguchi\Item\Tff220Define;
use App\View\AspitFoodView;

/**
 * 「売上予算シミュレータ」の明細画面の月予算直接入力テーブル部品のCTPファイル。
 * ※load_meisai.ctp から include される。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var array         $requestData
 * @var string        $yosanShoninStatus
 * @var array         $monthYosanData
 * @var array         $monthYosanDirectInputData
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
?>

<div id="monthYosanDirectInputContainer">
    <div id="monthYosanDirectInput_cellColorInformationContainer" class="flexbox-flex-start display-none">
        <div class="cell-color-different"><?php /* 色の凡例 */ ?></div>
        <div>：実績変更によって、差異のある項目で前回入力値を表示</div>
    </div>
    <?= $this->AspitFood->hidden('recalculateKubun', ['id' => 'recalculateKubun', 'value' => $monthYosanData['予算']['monthYosanDirectInput']['月予算直接入力再計算区分']]) ?>
    <table id="monthYosanDirectInputDataTable" class="detail-table">
        <colgroup>
            <col class="day-of-week"/>
            <col class="date-count"/>
            <col class="old-uriage"/>
            <col class="old-yosan"/>
            <col class="old-customer-count"/>
            <col class="old-seat-count"/>
            <col class="old-rotation-rate"/>
            <col class="old-customer-tanka"/>
            <col class="old-complete-rate"/>
            <col class="yosan-customer-count-grow-rate-left"/>
            <col class="yosan-customer-count-grow-rate-right"/>
            <col class="yosan-rotation-rate"/>
            <col class="yosan-customer-tanka-subtract-left"/>
            <col class="yosan-customer-tanka-subtract-right"/>
            <col class="yosan-grow-rate"/>
            <col class="yosan-uriage"/>
            <col class="yosan-ratio"/>
            <col class="yosan-personal-cost-rate"/>
        </colgroup>
        <thead>
        <tr>
            <td class="simulator-header" colspan="18">
                <div class="simulator-header">
                    <?php if ($yosanShoninStatus !== '2'): ?>
                        <?php /* 未承認 */ ?>
                        <div class="flexbox-space-between">
                            <div class="table-title flexbox-flex-start <?= Tff220Define::isUsingSimulator('monthYosanDirectInput', $monthYosanData) ? 'using-simulator' : '' ?>">
                                <span>■月予算から曜日別に割り振り</span>
                                <span class="using-label <?= Tff220Define::isUsingSimulator('monthYosanDirectInput', $monthYosanData) ? '' : 'display-none' ?>">採用中</span>
                            </div>
                            <div class="flexbox-flex-end">
                                <div id="monthYosanDirectInputDelete"
                                     data-simulator-name="monthYosanDirectInput" data-simulator-id="1"
                                     class="delete-button text-button meisai-button base-color">
                                    当シミュレートデータを削除
                                </div>
                                <div id="monthYosanDirectInputUsing"
                                     class="using-button text-button meisai-button base-color">
                                    確定時に当予算を採用する
                                </div>
                            </div>
                        </div>
                        <div class="flexbox-space-between">
                            <div class="flexbox-flex-start">
                                <div id="recalculateByDayOfWeek"
                                     class="text-button meisai-button base-color">
                                    当予算を曜日別平均割で再計算
                                </div>
                                <div id="recalculateByDay" class="text-button meisai-button base-color">
                                    当予算を日割で再計算
                                </div>
                            </div>
                            <div class="flexbox-flex-end">
                                入力項目：
                                <?= $this->AspitFood->radio('monthYosanDirectInput_inputType', Tff220Define::getInputTypeKubunList(),
                                    ['value' => h($monthYosanData['予算']['monthYosanDirectInput']['入力項目']), 'class' => 'radio-input-type']); ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php /* 承認済 */ ?>
                        <div class="table-title flexbox-flex-start <?= Tff220Define::isUsingSimulator('monthYosanDirectInput', $monthYosanData) ? 'using-simulator' : '' ?>">
                            <span>■月予算から曜日別に割り振り</span>
                            <span class="using-label <?= Tff220Define::isUsingSimulator('monthYosanDirectInput', $monthYosanData) ? '' : 'display-none' ?>">採用中</span>
                        </div>
                        <div class="flexbox-flex-end">
                            入力項目：<?= Tff220Define::getInputTypeKubun((int)[$monthYosanData['予算']['monthYosanDirectInput']['入力項目']]) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <tr>
            <td rowspan="2" colspan="2">月度</td>
            <td colspan="7" class="table-cell-light-color">
                <span>過去実績平均</span>
                <span class="label-target-getsudo-range">
                    (
                    <?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                    <?php if ($requestData['targetGetsudoFromYM'] !== $requestData['targetGetsudoToYM']): ?>
                        ～
                        <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>
                    <?php endif; ?>
                    )
                </span>
            </td>
            <td colspan="9">
                <div class="flexbox-space-between">
                    <div><?php /* レイアウト調整用 */ ?></div>
                    <div>予算</div>
                    <div data-prefix="monthYosanDirectInputDetailToggleButton" data-is-fixed="false">
                        <?= $this->AspitFood->toggleTriangleIcons('monthYosanDirectInputDetailToggleButton') ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="table-cell-light-color">売上</td>
            <td class="table-cell-light-color">予算</td>
            <td class="table-cell-light-color">客数</td>
            <td class="table-cell-light-color">席数</td>
            <td class="table-cell-light-color">回転率</td>
            <td class="table-cell-light-color">客単価</td>
            <td class="table-cell-light-color">達成率</td>
            <td colspan="2">
                <label class="description">
                    客数伸び率
                    <input type="hidden" class="id"
                           value="description_customerCountGrowRate_RotationRate">
                </label>
            </td>
            <td>
                <label class="description">
                    回転率
                    <input type="hidden" class="id"
                           value="description_customerCountGrowRate_RotationRate">
                </label>
            </td>
            <td colspan="2">
                <label class="description">
                    客単価加減値
                    <input type="hidden" class="id" value="description_customerTankaSubtract">
                </label>
            </td>
            <td>
                <label class="description">
                    予算伸び率
                    <input type="hidden" class="id" value="description_yosanGrowRate">
                </label>
            </td>
            <td>売上予算</td>
            <td>構成比</td>
            <td>人件費率</td>
        </tr>
        </thead>
        <tbody>
        <?php
        $oldRow = $monthYosanData['過去実績平均'];
        $yosanRow = $monthYosanData['予算']['monthYosanDirectInput'];
        ?>
        <tr>
            <td class="table-cell-center" colspan="2">
                <span><?= h($monthYosanData['月度']) ?></span>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['売上'])) ?></span>
                <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
                <?= $this->AspitFood->hidden('oldTotalUriage', ['value' => $oldRow['総売上']]) ?>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['予算'])) ?></span>
                <?= $this->AspitFood->hidden('oldYosan', ['value' => $oldRow['予算']]) ?>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['客数'])) ?></span>
                <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $oldRow['客数']]) ?>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['席数'])) ?></span>
                <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $oldRow['席数']]) ?>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['回転率'], 2)) ?></span>
                <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $oldRow['回転率']]) ?>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['客単価'])) ?></span>
                <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $oldRow['客単価']]) ?>
            </td>
            <td class="table-cell-right">
                <span><?= h(Tff220Define::formatNumber($oldRow['達成率'], 2)) ?></span>%
                <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $oldRow['達成率']]) ?>
            </td>
            <td class="table-cell-right">
                <div class="input-customer-count display-none">
                    <?= $this->AspitFood->text('yosanCustomerCountGrowRate', 6,
                        ['class'             => 'validate-target numeric-6',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['客数伸び率'], 1)),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '客数伸び率',
                         'data-int-digit'    => '3',
                         'data-dec-digit'    => '1',
                         'data-not-minus'    => '0']); ?>
                    %
                </div>
                <div class="label-customer-count">
                    <span data-cell-name="labelCustomerCountGrowRate"><?= h(Tff220Define::formatNumber($yosanRow['客数伸び率'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('customerCountGrowRate',
                        ['id' => 'monthYosanDirectInput_customerCountGrowRate', 'value' => h($yosanRow['客数伸び率'])]) ?>
                </div>
            </td>
            <td class="table-cell-right">
                <div class="input-customer-count display-none">
                    <?= $this->AspitFood->text('yosanCustomerCount', 6,
                        ['class'             => 'validate-target numeric-6',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['客数'])),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '客数',
                         'data-int-digit'    => '5',
                         'data-dec-digit'    => '0',
                         'data-not-minus'    => '1']); ?>
                </div>
                <div class="label-customer-count">
                    <span data-cell-name="labelCustomerCount"><?= h(Tff220Define::formatNumber($yosanRow['客数'])) ?></span>
                    <?= $this->AspitFood->hidden('customerCount',
                        ['id' => 'monthYosanDirectInput_customerCount', 'value' => h(Tff220Define::formatNumber($yosanRow['客数']))]); ?>
                </div>
            </td>
            <td class="table-cell-right">
                <div class="input-customer-count display-none">
                    <?= $this->AspitFood->text('yosanRotationRate', 6,
                        ['class'             => 'validate-target numeric-6',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['回転率'], 2)),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '回転率',
                         'data-int-digit'    => '3',
                         'data-dec-digit'    => '2',
                         'data-not-minus'    => '1']); ?>
                </div>
                <div class="label-customer-count">
                    <span data-cell-name="labelRotationRate"><?= h(Tff220Define::formatNumber($yosanRow['回転率'], 2)) ?></span>
                    <?= $this->AspitFood->hidden('rotationRate',
                        ['id' => 'monthYosanDirectInput_rotationRate', 'value' => h($yosanRow['回転率'])]); ?>
                </div>
            </td>
            <td class="table-cell-right">
                <div class="input-customer-tanka display-none">
                    <?= $this->AspitFood->text('yosanCustomerTankaSubtract', 8,
                        ['class'             => 'validate-target numeric-8',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['客単価加減値'])),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '客単価加減値',
                         'data-int-digit'    => '6',
                         'data-dec-digit'    => '0',
                         'data-not-minus'    => '0']); ?>
                    円
                </div>
                <div class="label-customer-tanka">
                    <span data-cell-name="labelCustomerTankaSubtract"><?= h(Tff220Define::formatNumber($yosanRow['客単価加減値'])) ?></span>円
                    <?= $this->AspitFood->hidden('customerTankaSubtract',
                        ['id' => 'monthYosanDirectInput_customerTankaSubtract', 'value' => h($yosanRow['客単価加減値'])]); ?>
                </div>
            </td>
            <td class="table-cell-right">
                <div class="input-customer-tanka display-none">
                    <?= $this->AspitFood->text('yosanCustomerTanka', 7,
                        ['class'             => 'validate-target numeric-7',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['客単価'])),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '客単価',
                         'data-int-digit'    => '6',
                         'data-dec-digit'    => '0',
                         'data-not-minus'    => '1']); ?>
                </div>
                <div class="label-customer-tanka">
                    <span data-cell-name="labelCustomerTanka"><?= h(Tff220Define::formatNumber($yosanRow['客単価'])) ?></span>
                    <?= $this->AspitFood->hidden('customerTanka',
                        ['id' => 'monthYosanDirectInput_customerTanka', 'value' => h($yosanRow['客単価'])]); ?>
                </div>
            </td>
            <td class="table-cell-right">
                <div class="input-kingaku display-none">
                    <?= $this->AspitFood->text('yosanYosanGrowRate', 6,
                        ['class'             => 'validate-target numeric-6',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['予算伸び率'], 1)),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '予算伸び率',
                         'data-int-digit'    => '3',
                         'data-dec-digit'    => '1',
                         'data-not-minus'    => '0']); ?>
                    %
                </div>
                <div class="label-kingaku">
                    <span data-cell-name="labelYosanGrowRate"><?= h(Tff220Define::formatNumber($yosanRow['予算伸び率'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('yosanGrowRate',
                        ['id' => 'monthYosanDirectInput_yosanGrowRate', 'value' => h($yosanRow['予算伸び率'])]); ?>
                </div>
            </td>
            <td class="table-cell-right">
                <div class="input-kingaku display-none">
                    <?= $this->AspitFood->text('yosanUriageYosan', 11,
                        ['id'                => "monthYosanDirectInput_yosanUriageYosan",
                         'class'             => 'validate-target numeric-11',
                         'value'             => h(Tff220Define::formatNumber($yosanRow['売上予算'])),
                         'data-getsudo-flag' => '1',
                         'data-item-name'    => '売上予算',
                         'data-int-digit'    => '9',
                         'data-dec-digit'    => '0',
                         'data-not-minus'    => '1']); ?>
                </div>
                <div class="label-kingaku">
                    <span data-cell-name="labelUriageYosan"><?= h(Tff220Define::formatNumber($yosanRow['売上予算'])) ?></span>
                    <?= $this->AspitFood->hidden('uriageYosan',
                        ['id' => 'monthYosanDirectInput_uriageYosan', 'value' => h($yosanRow['売上予算'])]); ?>
                </div>
            </td>
            <td class="table-cell-right">
                <?php /* 月テーブルに構成比は無し */ ?>
            </td>
            <td class="table-cell-right">
                <span id="monthYosanDirectInputPersonalCostRateLabel">
                    <?php if ($requestData['viewPersonalCostTable'] === '1'): ?>
                        <?= h(Tff220Define::formatNumber($yosanRow['人件費率'], 1) . '%') ?>
                    <?php endif; ?>
                </span>
                <?= $this->AspitFood->hidden('monthYosanDirectInput_personalCostRate',
                    ['id' => 'monthYosanDirectInput_personalCostRate', 'value' => h($yosanRow['人件費率'])]); ?>
            </td>
        </tr>
        </tbody>
        <thead class="simulator-detail-table">
        <tr class="table-margin-row">
            <td colspan="18">
                <div class="flexbox-space-between">
                    <div id="monthYosanDirectInput_detailLabel">
                        <?= h($monthYosanData['予算']['monthYosanDirectInput']['月予算直接入力再計算区分'] === '2' ? '月予算を日割で再計算' : '月予算を曜日別平均割で再計算'); ?>
                    </div>
                    <div class="detail-table-arrow-down"></div>
                </div>
            </td>
        </tr>
        <tr>
            <td rowspan="2">曜日</td>
            <td rowspan="2">日数</td>
            <td colspan="7" class="table-cell-light-color">
                <span>過去実績平均</span>
                <span class="label-target-getsudo-range">
                    (
                    <?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                    <?php if ($requestData['targetGetsudoFromYM'] !== $requestData['targetGetsudoToYM']): ?>
                        ～
                        <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>
                    <?php endif; ?>
                    )
                </span>
            </td>
            <td colspan="9">
                <div class="flexbox-center">予算</div>
            </td>
        </tr>
        <tr>
            <td class="table-cell-light-color">売上</td>
            <td class="table-cell-light-color">予算</td>
            <td class="table-cell-light-color">客数</td>
            <td class="table-cell-light-color">席数</td>
            <td class="table-cell-light-color">回転率</td>
            <td class="table-cell-light-color">客単価</td>
            <td class="table-cell-light-color">達成率</td>
            <td colspan="2">
                <label class="description">
                    客数伸び率
                    <input type="hidden" class="id"
                           value="description_customerCountGrowRate_RotationRate">
                </label>
            </td>
            <td>
                <label class="description">
                    回転率
                    <input type="hidden" class="id"
                           value="description_customerCountGrowRate_RotationRate">
                </label>
            </td>
            <td colspan="2">
                <label class="description">
                    客単価加減値
                    <input type="hidden" class="id" value="description_customerTankaSubtract">
                </label>
            </td>
            <td>
                <label class="description">
                    予算伸び率
                    <input type="hidden" class="id" value="description_yosanGrowRate">
                </label>
            </td>
            <td>売上予算</td>
            <td>構成比</td>
            <td>人件費率</td>
        </tr>
        </thead>
        <tbody class="simulator-detail-table">
        <?php
        $index = 0;
        ?>
        <?php foreach ($monthYosanDirectInputData as $key => $row): ?>
            <?php
            $dayOfWeekClass = '';
            if ($key - 1 === array_search('日', DateTimeUtility::WEEKDAYS_SHORT)) {
                $dayOfWeekClass = 'label-sunday';
            } elseif
            ($key - 1 === array_search('土', DateTimeUtility::WEEKDAYS_SHORT)) {
                $dayOfWeekClass = 'label-saturday';
            }
            $index++;
            ?>
            <tr data-index="<?= h($index) ?>">
                <td class="table-cell-center">
                                <span class="<?= h($dayOfWeekClass) ?>">
                                    <?= h(DateTimeUtility::WEEKDAYS_SHORT[$key - 1]) ?>
                                </span>
                    <?= $this->AspitFood->hidden('rowKubun', ['id' => "monthYosanDirectInput_rowKubun_$index", 'value' => $key]) ?>
                </td>
                <td class="table-cell-center">
                    <span><?= h($row['日数']) ?></span>
                    <?= $this->AspitFood->hidden('dateCount', ['id' => "monthYosanDirectInput_dateCount_$index", 'value' => $row['日数']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldUriage"><?= h(Tff220Define::formatNumber($row['過去実績平均']['売上'])) ?></span>
                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $row['過去実績平均']['売上']]) ?>
                    <?= $this->AspitFood->hidden('workUriage', ['value' => $row['過去実績平均']['売上']]) ?>
                    <?= $this->AspitFood->hidden('oldTotalUriage', ['value' => $row['過去実績平均']['総売上']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldYosan"><?= h(Tff220Define::formatNumber($row['過去実績平均']['予算'])) ?></span>
                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $row['過去実績平均']['予算']]) ?>
                    <?= $this->AspitFood->hidden('workYosan', ['value' => $row['過去実績平均']['予算']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldCustomerCount"><?= h(Tff220Define::formatNumber($row['過去実績平均']['客数'])) ?></span>
                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $row['過去実績平均']['客数']]) ?>
                    <?= $this->AspitFood->hidden('workCustomerCount', ['value' => $row['過去実績平均']['客数']]) ?>
                </td>
                <td class="table-cell-right">
                    <span><?= h(Tff220Define::formatNumber($row['過去実績平均']['席数'])) ?></span>
                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $row['過去実績平均']['席数']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldRotationRate"><?= h(Tff220Define::formatNumber($row['過去実績平均']['回転率'], 2)) ?></span>
                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $row['過去実績平均']['回転率']]) ?>
                    <?= $this->AspitFood->hidden('workRotationRate', ['value' => $row['過去実績平均']['回転率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldCustomerTanka"><?= h(Tff220Define::formatNumber($row['過去実績平均']['客単価'])) ?></span>
                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $row['過去実績平均']['客単価']]) ?>
                    <?= $this->AspitFood->hidden('workCustomerTanka', ['value' => $row['過去実績平均']['客単価']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldCompleteRate"><?= h(Tff220Define::formatNumber($row['過去実績平均']['達成率'], 2)) ?></span>%
                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $row['過去実績平均']['達成率']]) ?>
                    <?= $this->AspitFood->hidden('workCompleteRate', ['value' => $row['過去実績平均']['達成率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerCountGrowRate"><?= h(Tff220Define::formatNumber($row['予算']['客数伸び率'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('customerCountGrowRate',
                        ['id' => "monthYosanDirectInput_customerCountGrowRate_$index", 'value' => $row['予算']['客数伸び率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerCount"><?= h(Tff220Define::formatNumber($row['予算']['客数'])) ?></span>
                    <?= $this->AspitFood->hidden('customerCount',
                        ['id' => "monthYosanDirectInput_customerCount_$index", 'value' => $row['予算']['客数']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanRotationRate"><?= h(Tff220Define::formatNumber($row['予算']['回転率'], 2)) ?></span>
                    <?= $this->AspitFood->hidden('rotationRate',
                        ['id' => "monthYosanDirectInput_rotationRate_$index", 'value' => $row['予算']['回転率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerTankaSubtract"><?= h(Tff220Define::formatNumber($row['予算']['客単価加減値'])) ?></span>円
                    <?= $this->AspitFood->hidden('customerTankaSubtract',
                        ['id' => "monthYosanDirectInput_customerTankaSubtract_$index", 'value' => $row['予算']['客単価加減値']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerTanka"><?= h(Tff220Define::formatNumber($row['予算']['客単価'])) ?></span>
                    <?= $this->AspitFood->hidden('customerTanka',
                        ['id' => "monthYosanDirectInput_customerTanka_$index", 'value' => $row['予算']['客単価']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanYosanGrowRate"><?= h(Tff220Define::formatNumber($row['予算']['予算伸び率'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('yosanGrowRate',
                        ['id' => "monthYosanDirectInput_yosanGrowRate_$index", 'value' => $row['予算']['予算伸び率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanUriageYosan"><?= h(Tff220Define::formatNumber($row['予算']['売上予算'])) ?></span>
                    <?= $this->AspitFood->hidden('uriageYosan',
                        ['id' => "monthYosanDirectInput_uriageYosan_$index", 'value' => $row['予算']['売上予算']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanRatio"><?= h(Tff220Define::formatNumber($row['予算']['構成比'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('ratio',
                        ['id' => "monthYosanDirectInput_ratio_$index", 'value' => $row['予算']['構成比']]) ?>
                </td>
                <td class="table-cell-right">
                    <?php if ($requestData['personalCostInputType'] === '1'): ?>
                        <span data-cell-name="yosanPersonalCostRate"><?= h(Tff220Define::formatNumber($row['予算']['人件費率'], 1) . '%') ?></span>
                    <?php else: ?>
                        <span data-cell-name="yosanPersonalCostRate"></span>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('personalCostRate',
                        ['id' => "monthYosanDirectInput_personalCostRate_$index", 'value' => $row['予算']['人件費率']]) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>