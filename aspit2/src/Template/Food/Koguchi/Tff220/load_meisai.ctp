<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「売上予算シミュレータ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var string        $yosanShoninStatus
 * @var string        $existsMonthYosanDirectInputData
 * @var string        $existsDayOfWeekData
 * @var string        $existsWeekdayAndHolidayData
 * @var string        $existsDateData
 * @var array         $monthYosanData
 * @var array         $monthYosanDirectInputData
 * @var array         $dayOfWeekData
 * @var array         $weekdayAndHolidayData
 * @var array         $dateData
 * @var string        $calculateDateCount
 * @var array         $personalCostData
 * @var array         $personalCostTotalData
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */

//TODO：一通り実装完了したらload_meisai.ctpを複数に分割したい。
//TODO：参考：https://cosmicb-2s.backlog.com/git/V2A9/php/pullRequests/31#comment-104826

/**
 * 数値フォーマット（数値評価できない場合はそのまま）
 * @param string $value    フォーマット対象
 * @param int    $decimals 小数以下の桁数
 * @return string フォーマット文字列
 */
$numberFormat = function (string $value, int $decimals = 0) {
    if (is_numeric($value)) {
        return number_format((float)$value, $decimals);
    } else {
        return $value;
    }
};

//区分値
$inputTypeKubun = ['1' => '客数と金額', '2' => '客単価と金額', '3' => '客数と客単価'];
$dayTypeList = [1 => '平日', 2 => '祝前日', 3 => '祝日', 4 => '週末'];

//採用中シミュレータ名
$usingSimulatorName = array_reduce($monthYosanData['予算'], function (string $carry, array $row) {
    if ($row['採用フラグ'] === '1') {
        $carry = $row['シミュレータ名'];
    }
    return $carry;
}, '');
?>

<?php if ($monthYosanData): ?>
    <?= $this->AspitFood->hidden('monthYosanDirectInput_exists', ['id' => 'monthYosanDirectInput_exists', 'value' => $existsMonthYosanDirectInputData]); ?>
    <?= $this->AspitFood->hidden('dayOfWeek_exists', ['id' => 'dayOfWeek_exists', 'value' => $existsDayOfWeekData]); ?>
    <?= $this->AspitFood->hidden('weekdayAndHoliday_exists', ['id' => 'weekdayAndHoliday_exists', 'value' => $existsWeekdayAndHolidayData]); ?>
    <?= $this->AspitFood->hidden('date_exists', ['id' => 'date_exists', 'value' => $existsDateData]); ?>

    <div id="detailArea_loadMeisai_head" class="flexbox-flex-end">
        <div id="buttonOpenWindowTar200" class="text-button meisai-command-button">予算実績表(曜日別)</div>
        <div id="buttonOpenWindowTar210" class="text-button meisai-command-button">予算実績表(月別)</div>
        <div id="buttonOpenWindowTar150" class="text-button meisai-command-button">客層別売上</div>
    </div>

    <div class="flexbox-flex-start">
        <div id="detailArea_loadMeisai_body">
            <?php /* ■ 月予算 ■ */ ?>
            <?php if ($monthYosanDirectInputData): ?>
                <?php
                $isUsing = $usingSimulatorName === 'monthYosanDirectInput';
                ?>
                <div id="monthYosanDirectInputContainer">
                    <div id="cellColorInformationContainer" class="flexbox-flex-start display-none">
                        <div class="cell-color-different"><?php /* 色の凡例 */ ?></div>
                        <div>：実績変更によって、差異のある項目で前回入力値を表示</div>
                    </div>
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
                                            <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                                <span>■月予算から曜日別に割り振り</span>
                                                <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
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
                                                <div id="recalculateByDay" class="text-button meisai-button base-color">
                                                    当予算を日割で再計算
                                                </div>
                                                <div id="recalculateByDayOfWeek"
                                                     class="text-button meisai-button base-color">
                                                    当予算を曜日別平均割で再計算
                                                </div>
                                            </div>
                                            <div class="flexbox-flex-end">
                                                入力項目：
                                                <?= $this->AspitFood->radio('monthYosanDirectInput_inputType', $inputTypeKubun,
                                                    ['value' => h($monthYosanData['予算']['monthYosanDirectInput']['入力項目']), 'class' => 'radio-input-type']); ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <?php /* 承認済 */ ?>
                                        <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                            <span>■月予算から曜日別に割り振り</span>
                                            <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                        </div>
                                        <div class="flexbox-flex-end">
                                            入力項目：<?= $inputTypeKubun[$monthYosanData['予算']['monthYosanDirectInput']['入力項目']] ?>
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
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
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
                                <span><?= h($numberFormat($oldRow['売上'])) ?></span>
                                <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['予算'])) ?></span>
                                <?= $this->AspitFood->hidden('oldYosan', ['value' => $oldRow['予算']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $oldRow['客数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['席数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $oldRow['席数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $oldRow['回転率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $oldRow['客単価']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['達成率'], 2)) ?></span>%
                                <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $oldRow['達成率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-customer-count display-none">
                                    <?= $this->AspitFood->text('yosanCustomerCountGrowRate', 6,
                                        ['class'             => 'validate-target numeric-6',
                                         'value'             => h($numberFormat($yosanRow['客数伸び率'], 1)),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '客数伸び率',
                                         'data-int-digit'    => '3',
                                         'data-dec-digit'    => '1',
                                         'data-not-minus'    => '0']); ?>
                                    %
                                </div>
                                <div class="label-customer-count">
                                    <span data-cell-name="labelCustomerCountGrowRate"><?= h($numberFormat($yosanRow['客数伸び率'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('customerCountGrowRate',
                                        ['id' => 'monthYosanDirectInput_customerCountGrowRate', 'value' => h($yosanRow['客数伸び率'])]) ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-customer-count display-none">
                                    <?= $this->AspitFood->text('yosanCustomerCount', 6,
                                        ['class'             => 'validate-target numeric-6',
                                         'value'             => h($numberFormat($yosanRow['客数'])),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '客数',
                                         'data-int-digit'    => '5',
                                         'data-dec-digit'    => '0',
                                         'data-not-minus'    => '1']); ?>
                                </div>
                                <div class="label-customer-count">
                                    <span data-cell-name="labelCustomerCount"><?= h($numberFormat($yosanRow['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('customerCount',
                                        ['id' => 'monthYosanDirectInput_customerCount', 'value' => h($numberFormat($yosanRow['客数']))]); ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-customer-count display-none">
                                    <?= $this->AspitFood->text('yosanRotationRate', 6,
                                        ['class'             => 'validate-target numeric-6',
                                         'value'             => h($numberFormat($yosanRow['回転率'], 2)),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '回転率',
                                         'data-int-digit'    => '3',
                                         'data-dec-digit'    => '2',
                                         'data-not-minus'    => '1']); ?>
                                </div>
                                <div class="label-customer-count">
                                    <span data-cell-name="labelRotationRate"><?= h($numberFormat($yosanRow['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('rotationRate',
                                        ['id' => 'monthYosanDirectInput_rotationRate', 'value' => h($yosanRow['回転率'])]); ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-customer-tanka display-none">
                                    <?= $this->AspitFood->text('yosanCustomerTankaSubtract', 8,
                                        ['class'             => 'validate-target numeric-8',
                                         'value'             => h($numberFormat($yosanRow['客単価加減値'])),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '客単価加減値',
                                         'data-int-digit'    => '6',
                                         'data-dec-digit'    => '0',
                                         'data-not-minus'    => '0']); ?>
                                    円
                                </div>
                                <div class="label-customer-tanka">
                                    <span data-cell-name="labelCustomerTankaSubtract"><?= h($numberFormat($yosanRow['客単価加減値'])) ?></span>円
                                    <?= $this->AspitFood->hidden('customerTankaSubtract',
                                        ['id' => 'monthYosanDirectInput_customerTankaSubtract', 'value' => h($yosanRow['客単価加減値'])]); ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-customer-tanka display-none">
                                    <?= $this->AspitFood->text('yosanCustomerTanka', 7,
                                        ['class'             => 'validate-target numeric-7',
                                         'value'             => h($numberFormat($yosanRow['客単価'])),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '客単価',
                                         'data-int-digit'    => '6',
                                         'data-dec-digit'    => '0',
                                         'data-not-minus'    => '1']); ?>
                                </div>
                                <div class="label-customer-tanka">
                                    <span data-cell-name="labelCustomerTanka"><?= h($numberFormat($yosanRow['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('customerTanka',
                                        ['id' => 'monthYosanDirectInput_customerTanka', 'value' => h($yosanRow['客単価'])]); ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-kingaku display-none">
                                    <?= $this->AspitFood->text('yosanYosanGrowRate', 6,
                                        ['class'             => 'validate-target numeric-6',
                                         'value'             => h($numberFormat($yosanRow['予算伸び率'], 1)),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '予算伸び率',
                                         'data-int-digit'    => '3',
                                         'data-dec-digit'    => '1',
                                         'data-not-minus'    => '0']); ?>
                                    %
                                </div>
                                <div class="label-kingaku">
                                    <span data-cell-name="labelYosanGrowRate"><?= h($numberFormat($yosanRow['予算伸び率'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('yosanGrowRate',
                                        ['id' => 'monthYosanDirectInput_yosanGrowRate', 'value' => h($yosanRow['予算伸び率'])]); ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <div class="input-kingaku display-none">
                                    <?= $this->AspitFood->text('yosanUriageYosan', 11,
                                        ['id'                => "monthYosanDirectInput_yosanUriageYosan",
                                         'class'             => 'validate-target numeric-11',
                                         'value'             => h($numberFormat($yosanRow['売上予算'])),
                                         'data-getsudo-flag' => '1',
                                         'data-item-name'    => '売上予算',
                                         'data-int-digit'    => '9',
                                         'data-dec-digit'    => '0',
                                         'data-not-minus'    => '1']); ?>
                                </div>
                                <div class="label-kingaku">
                                    <span data-cell-name="labelUriageYosan"><?= h($numberFormat($yosanRow['売上予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('uriageYosan',
                                        ['id' => 'monthYosanDirectInput_uriageYosan', 'value' => h($yosanRow['売上予算'])]); ?>
                                </div>
                            </td>
                            <td class="table-cell-right">
                                <?php /* 月テーブルに構成比は無し */ ?>
                            </td>
                            <td class="table-cell-right">
                                <span id="monthYosanDirectInputPersonalCostRateLabel"><?= h($numberFormat($yosanRow['人件費率'], 1) . '%') ?></span>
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
                                        月予算を曜日別平均割で再計算
                                    </div>
                                    <div class="detail-table-arrow">
                                        <?php /* TODO：画像に置き換え */ ?>
                                        ↓
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td rowspan="2">曜日</td>
                            <td rowspan="2">日数</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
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
                                    <span data-cell-name="oldUriage"><?= h($numberFormat($row['過去実績平均']['売上'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $row['過去実績平均']['売上']]) ?>
                                    <?= $this->AspitFood->hidden('workUriage', ['value' => $row['過去実績平均']['売上']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldYosan"><?= h($numberFormat($row['過去実績平均']['予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $row['過去実績平均']['予算']]) ?>
                                    <?= $this->AspitFood->hidden('workYosan', ['value' => $row['過去実績平均']['予算']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldCustomerCount"><?= h($numberFormat($row['過去実績平均']['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $row['過去実績平均']['客数']]) ?>
                                    <?= $this->AspitFood->hidden('workCustomerCount', ['value' => $row['過去実績平均']['客数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['席数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $row['過去実績平均']['席数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldRotationRate"><?= h($numberFormat($row['過去実績平均']['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $row['過去実績平均']['回転率']]) ?>
                                    <?= $this->AspitFood->hidden('workRotationRate', ['value' => $row['過去実績平均']['回転率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldCustomerTanka"><?= h($numberFormat($row['過去実績平均']['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $row['過去実績平均']['客単価']]) ?>
                                    <?= $this->AspitFood->hidden('workCustomerTanka', ['value' => $row['過去実績平均']['客単価']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldCompleteRate"><?= h($numberFormat($row['過去実績平均']['達成率'], 2)) ?></span>%
                                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $row['過去実績平均']['達成率']]) ?>
                                    <?= $this->AspitFood->hidden('workCompleteRate', ['value' => $row['過去実績平均']['達成率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerCountGrowRate"><?= h($numberFormat($row['予算']['客数伸び率'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('customerCountGrowRate',
                                        ['id' => "monthYosanDirectInput_customerCountGrowRate_$index", 'value' => $row['予算']['客数伸び率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerCount"><?= h($numberFormat($row['予算']['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('customerCount',
                                        ['id' => "monthYosanDirectInput_customerCount_$index", 'value' => $row['予算']['客数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanRotationRate"><?= h($numberFormat($row['予算']['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('rotationRate',
                                        ['id' => "monthYosanDirectInput_rotationRate_$index", 'value' => $row['予算']['回転率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerTankaSubtract"><?= h($numberFormat($row['予算']['客単価加減値'])) ?></span>円
                                    <?= $this->AspitFood->hidden('customerTankaSubtract',
                                        ['id' => "monthYosanDirectInput_customerTankaSubtract_$index", 'value' => $row['予算']['客単価加減値']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerTanka"><?= h($numberFormat($row['予算']['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('customerTanka',
                                        ['id' => "monthYosanDirectInput_customerTanka_$index", 'value' => $row['予算']['客単価']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanYosanGrowRate"><?= h($numberFormat($row['予算']['予算伸び率'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('yosanGrowRate',
                                        ['id' => "monthYosanDirectInput_yosanGrowRate_$index", 'value' => $row['予算']['予算伸び率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanUriageYosan"><?= h($numberFormat($row['予算']['売上予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('uriageYosan',
                                        ['id' => "monthYosanDirectInput_uriageYosan_$index", 'value' => $row['予算']['売上予算']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanRatio"><?= h($numberFormat($row['予算']['構成比'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('ratio',
                                        ['id' => "monthYosanDirectInput_ratio_$index", 'value' => $row['予算']['構成比']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <?php if ($requestData['personalCostInputType'] === '1'): ?>
                                        <span data-cell-name="yosanPersonalCostRate"><?= h($numberFormat($row['予算']['人件費率'], 1) . '%') ?></span>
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
            <?php endif; ?>
            <?php /* ■ 曜日別 ■ */ ?>
            <?php if ($dayOfWeekData): ?>
                <?php
                $isUsing = $usingSimulatorName === 'dayOfWeek';
                ?>
                <div id="dayOfWeekContainer">
                    <table id="dayOfWeekDataTable" class="detail-table">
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
                                        <div class="flexbox-space-between">
                                            <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                                <span>■曜日別予算を積み上げ</span>
                                                <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                            </div>
                                            <div class="flexbox-flex-end">
                                                <div id="dayOfWeekDelete"
                                                     data-simulator-name="dayOfWeek" data-simulator-id="2"
                                                     class="delete-button text-button meisai-button base-color">
                                                    当シミュレートデータを削除
                                                </div>
                                                <div id="dayOfWeekUsing"
                                                     class="using-button text-button meisai-button base-color">
                                                    確定時に当予算を採用する
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flexbox-flex-end">
                                            入力項目：
                                            <?= $this->AspitFood->radio('dayOfWeek_inputType', $inputTypeKubun,
                                                ['value' => h($monthYosanData['予算']['dayOfWeek']['入力項目']), 'class' => 'radio-input-type']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                            <span>■曜日別予算を積み上げ</span>
                                            <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                        </div>
                                        <div class="flexbox-flex-end">
                                            入力項目：<?= $inputTypeKubun[$monthYosanData['予算']['dayOfWeek']['入力項目']] ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="getsudo" rowspan="2" colspan="2">月度</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
                            </span>
                            </td>
                            <td colspan="9">
                                <div class="flexbox-space-between">
                                    <div><?php /* レイアウト調整用 */ ?></div>
                                    <div>予算</div>
                                    <div data-prefix="dayOfWeekDetailToggleButton" data-is-fixed="false">
                                        <?= $this->AspitFood->toggleTriangleIcons('dayOfWeekDetailToggleButton') ?>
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
                        $yosanRow = $monthYosanData['予算']['dayOfWeek'];
                        ?>
                        <tr>
                            <td class="getsudo table-cell-center" colspan="2">
                                <span><?= h($monthYosanData['月度']) ?></span>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['売上'])) ?></span>
                                <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['予算'])) ?></span>
                                <?= $this->AspitFood->hidden('oldYosan', ['value' => $oldRow['予算']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $oldRow['客数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['席数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $oldRow['席数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $oldRow['回転率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $oldRow['客単価']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['達成率'], 2)) ?></span>%
                                <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $oldRow['達成率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerCountGrowRate"><?= h($numberFormat($yosanRow['客数伸び率'], 1)) ?></span>%
                                <?= $this->AspitFood->hidden('customerCountGrowRate',
                                    ['id' => 'dayOfWeek_customerCountGrowRate', 'value' => $yosanRow['客数伸び率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerCount"><?= h($numberFormat($yosanRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden('customerCount',
                                    ['id' => 'dayOfWeek_customerCount', 'value' => $yosanRow['客数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanRotationRate"><?= h($numberFormat($yosanRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden('rotationRate',
                                    ['id' => 'dayOfWeek_rotationRate', 'value' => $yosanRow['回転率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerTankaSubtract"><?= h($numberFormat($yosanRow['客単価加減値'])) ?></span>円
                                <?= $this->AspitFood->hidden('customerTankaSubtract',
                                    ['id' => 'dayOfWeek_customerTankaSubtract', 'value' => $yosanRow['客単価加減値']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerTanka"><?= h($numberFormat($yosanRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden('customerTanka',
                                    ['id' => 'dayOfWeek_customerTanka', 'value' => $yosanRow['客単価']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanYosanGrowRate"><?= h($numberFormat($yosanRow['予算伸び率'], 1)) ?></span>%
                                <?= $this->AspitFood->hidden('yosanGrowRate',
                                    ['id' => 'dayOfWeek_yosanGrowRate', 'value' => $yosanRow['予算伸び率']]) ?>
                            </td>
                            <td class="table-cell-right">
                            <span id="dayOfWeekUriageYosan"
                                  data-cell-name="yosanUriageYosan"><?= h($numberFormat($yosanRow['売上予算'])) ?></span>
                                <?= $this->AspitFood->hidden('uriageYosan',
                                    ['id' => 'dayOfWeek_uriageYosan', 'value' => $yosanRow['売上予算']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <?php /* 月テーブルに構成比は無し */ ?>
                            </td>
                            <td class="table-cell-right">
                                <span id="dayOfWeekPersonalCostRateLabel"><?= h($numberFormat($yosanRow['人件費率'], 1) . '%') ?></span>
                                <?= $this->AspitFood->hidden('personalCostRate',
                                    ['id' => 'dayOfWeek_personalCostRate', 'value' => $yosanRow['人件費率']]) ?>
                            </td>
                        </tr>
                        </tbody>
                        <thead class="simulator-detail-table">
                        <tr class="table-margin-row">
                            <td colspan="18">
                                <div class="flexbox-flex-end detail-table-arrow">
                                    <?php /* TODO：画像に置き換え */ ?>
                                    ↑
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td rowspan="2">曜日</td>
                            <td rowspan="2">日数</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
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
                        <?php foreach ($dayOfWeekData as $key => $row): ?>
                            <?php
                            $dayOfWeekClass = '';
                            if ($key - 1 === array_search('日', DateTimeUtility::WEEKDAYS_SHORT)) {
                                $dayOfWeekClass = 'label-sunday';
                            } elseif ($key - 1 === array_search('土', DateTimeUtility::WEEKDAYS_SHORT)) {
                                $dayOfWeekClass = 'label-saturday';
                            }
                            $index++;
                            ?>
                            <tr data-index="<?= h($index) ?>">
                                <td class="table-cell-center">
                                <span class="<?= h($dayOfWeekClass) ?>">
                                    <?= h(DateTimeUtility::WEEKDAYS_SHORT[$key - 1]) ?>
                                </span>
                                    <?= $this->AspitFood->hidden('rowKubun', ['id' => "dayOfWeek_rowKubun_$index", 'value' => $key]) ?>
                                </td>
                                <td class="table-cell-center">
                                    <span><?= h($row['日数']) ?></span>
                                    <?= $this->AspitFood->hidden('dateCount', ['id' => "dayOfWeek_dateCount_$index", 'value' => $row['日数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['売上'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $row['過去実績平均']['売上']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $row['過去実績平均']['予算']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $row['過去実績平均']['客数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['席数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $row['過去実績平均']['席数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['回転率']), 2) ?></span>
                                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $row['過去実績平均']['回転率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $row['過去実績平均']['客単価']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['達成率'], 2)) ?></span>%
                                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $row['過去実績平均']['達成率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-count display-none">
                                        <?= $this->AspitFood->text('yosanCustomerCountGrowRate', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['客数伸び率'], 1)),
                                             'data-item-name' => '客数伸び率',
                                             'data-int-digit' => '3',
                                             'data-dec-digit' => '1',
                                             'data-not-minus' => '0']); ?>
                                        %
                                    </div>
                                    <div class="label-customer-count">
                                        <span data-cell-name="labelCustomerCountGrowRate"><?= h($numberFormat($row['予算']['客数伸び率'], 1)) ?></span>%
                                        <?= $this->AspitFood->hidden('customerCountGrowRate',
                                            ['id' => "dayOfWeek_customerCountGrowRate_$index", 'value' => h($row['予算']['客数伸び率'])]) ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-count display-none">
                                        <?= $this->AspitFood->text('yosanCustomerCount', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['客数'])),
                                             'data-item-name' => '客数',
                                             'data-int-digit' => '5',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-customer-count">
                                        <span data-cell-name="labelCustomerCount"><?= h($numberFormat($row['予算']['客数'])) ?></span>
                                        <?= $this->AspitFood->hidden('customerCount',
                                            ['id' => "dayOfWeek_customerCount_$index", 'value' => h($numberFormat($row['予算']['客数']))]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-count display-none">
                                        <?= $this->AspitFood->text('yosanRotationRate', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['回転率'], 2)),
                                             'data-item-name' => '回転率',
                                             'data-int-digit' => '3',
                                             'data-dec-digit' => '2',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-customer-count">
                                        <span data-cell-name="labelRotationRate"><?= h($numberFormat($row['予算']['回転率'], 2)) ?></span>
                                        <?= $this->AspitFood->hidden('rotationRate',
                                            ['id' => "dayOfWeek_rotationRate_$index", 'value' => h($row['予算']['回転率'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-tanka display-none">
                                        <?= $this->AspitFood->text('yosanCustomerTankaSubtract', 8,
                                            ['class'          => 'validate-target numeric-8',
                                             'value'          => h($numberFormat($row['予算']['客単価加減値'])),
                                             'data-item-name' => '客単価加減値',
                                             'data-int-digit' => '6',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '0']); ?>
                                        円
                                    </div>
                                    <div class="label-customer-tanka">
                                        <span data-cell-name="labelCustomerTankaSubtract"><?= h($numberFormat($row['予算']['客単価加減値'])) ?></span>円
                                        <?= $this->AspitFood->hidden('customerTankaSubtract',
                                            ['id' => "dayOfWeek_customerTankaSubtract_$index", 'value' => h($row['予算']['客単価加減値'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-tanka display-none">
                                        <?= $this->AspitFood->text('yosanCustomerTanka', 7,
                                            ['class'          => 'validate-target numeric-7',
                                             'value'          => h($numberFormat($row['予算']['客単価'])),
                                             'data-item-name' => '客単価',
                                             'data-int-digit' => '6',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-customer-tanka">
                                        <span data-cell-name="labelCustomerTanka"><?= h($numberFormat($row['予算']['客単価'])) ?></span>
                                        <?= $this->AspitFood->hidden('customerTanka',
                                            ['id' => "dayOfWeek_customerTanka_$index", 'value' => h($row['予算']['客単価'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-kingaku display-none">
                                        <?= $this->AspitFood->text('yosanYosanGrowRate', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['予算伸び率'], 1)),
                                             'data-item-name' => '予算伸び率',
                                             'data-int-digit' => '3',
                                             'data-dec-digit' => '1',
                                             'data-not-minus' => '0']); ?>
                                        %
                                    </div>
                                    <div class="label-kingaku">
                                        <span data-cell-name="labelYosanGrowRate"><?= h($numberFormat($row['予算']['予算伸び率'], 1)) ?></span>%
                                        <?= $this->AspitFood->hidden('yosanGrowRate',
                                            ['id' => "dayOfWeek_yosanGrowRate_$index", 'value' => h($row['予算']['予算伸び率'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-kingaku display-none">
                                        <?= $this->AspitFood->text('yosanUriageYosan', 11,
                                            ['class'          => 'validate-target numeric-11',
                                             'value'          => h($numberFormat($row['予算']['売上予算'])),
                                             'data-item-name' => '売上予算',
                                             'data-int-digit' => '9',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-kingaku">
                                        <span data-cell-name="labelUriageYosan"><?= h($numberFormat($row['予算']['売上予算'])) ?></span>
                                        <?= $this->AspitFood->hidden('uriageYosan',
                                            ['id' => "dayOfWeek_uriageYosan_$index", 'value' => h($row['予算']['売上予算'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanRatio"><?= h($numberFormat($row['予算']['構成比'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('ratio',
                                        ['id' => "dayOfWeek_ratio_$index", 'value' => $row['予算']['構成比']]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <?php if ($requestData['personalCostInputType'] === '1'): ?>
                                        <span data-cell-name="yosanPersonalCostRate"><?= h($numberFormat($row['予算']['人件費率']) . '%') ?></span>
                                    <?php else: ?>
                                        <span data-cell-name="yosanPersonalCostRate"></span>
                                    <?php endif; ?>
                                    <?= $this->AspitFood->hidden("personalCostRate",
                                        ['id' => "dayOfWeek_personalCostRate_$index", 'value' => $row['予算']['人件費率']]); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* ■ 平日・週末別予算を積み上げ ■ */ ?>
            <?php if ($weekdayAndHolidayData): ?>
                <?php
                $isUsing = $usingSimulatorName === 'weekdayAndHoliday';
                ?>
                <div id="weekdayAndHolidayContainer">
                    <table id="weekdayAndHolidayDataTable" class="detail-table">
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
                                        <div class="flexbox-space-between">
                                            <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                                <span>■平日・週末別予算を積み上げ</span>
                                                <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                            </div>
                                            <div class="flexbox-flex-end">
                                                <div id="weekdayAndHolidayDelete"
                                                     data-simulator-name="weekdayAndHoliday" data-simulator-id="3"
                                                     class="delete-button text-button meisai-button base-color">
                                                    当シミュレートデータを削除
                                                </div>
                                                <div id="weekdayAndHolidayUsing"
                                                     class="using-button text-button meisai-button base-color">
                                                    確定時に当予算を採用する
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flexbox-flex-end">
                                            入力項目：
                                            <?= $this->AspitFood->radio('weekdayAndHoliday_inputType', $inputTypeKubun,
                                                ['value' => h($monthYosanData['予算']['weekdayAndHoliday']['入力項目']), 'class' => 'radio-input-type']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                            <span>■平日・週末別予算を積み上げ</span>
                                            <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                        </div>
                                        <div class="flexbox-flex-end">
                                            入力項目：<?= $inputTypeKubun[$monthYosanData['予算']['weekdayAndHoliday']['入力項目']] ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="getsudo" rowspan="2" colspan="2">月度</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
                            </span>
                            </td>
                            <td colspan="9">
                                <div class="flexbox-space-between">
                                    <div><?php /* レイアウト調整用 */ ?></div>
                                    <div>予算</div>
                                    <div data-prefix="weekdayAndHolidayDetailToggleButton" data-is-fixed="false">
                                        <?= $this->AspitFood->toggleTriangleIcons('weekdayAndHolidayDetailToggleButton') ?>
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
                        $yosanRow = $monthYosanData['予算']['weekdayAndHoliday'];
                        ?>
                        <tr>
                            <td class="getsudo table-cell-center" colspan="2">
                                <span><?= h($monthYosanData['月度']) ?></span>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['売上'])) ?></span>
                                <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['予算'])) ?></span>
                                <?= $this->AspitFood->hidden('oldYosan', ['value' => $oldRow['予算']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $oldRow['客数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['席数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $oldRow['席数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $oldRow['回転率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $oldRow['客単価']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['達成率'], 2)) ?></span>%
                                <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $oldRow['達成率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerCountGrowRate"><?= h($numberFormat($yosanRow['客数伸び率'])) ?></span>%
                                <?= $this->AspitFood->hidden("customerCountGrowRate",
                                    ['id' => "weekdayAndHoliday_customerCountGrowRate", 'value' => $yosanRow['客数伸び率']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerCount"><?= h($numberFormat($yosanRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden("customerCount",
                                    ['id' => "weekdayAndHoliday_customerCount", 'value' => $yosanRow['客数']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanRotationRate"><?= h($numberFormat($yosanRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden("rotationRate",
                                    ['id' => "weekdayAndHoliday_rotationRate", 'value' => $yosanRow['回転率']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerTankaSubtract"><?= h($numberFormat($yosanRow['客単価加減値'])) ?></span>円
                                <?= $this->AspitFood->hidden("customerTankaSubtract",
                                    ['id' => "weekdayAndHoliday_customerTankaSubtract", 'value' => $yosanRow['客単価加減値']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerTanka"><?= h($numberFormat($yosanRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden("customerTanka",
                                    ['id' => "weekdayAndHoliday_customerTanka", 'value' => $yosanRow['客単価']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanYosanGrowRate"><?= h($numberFormat($yosanRow['予算伸び率'], 1)) ?></span>%
                                <?= $this->AspitFood->hidden("yosanGrowRate",
                                    ['id' => "weekdayAndHoliday_yosanGrowRate", 'value' => $yosanRow['予算伸び率']]); ?>
                            </td>
                            <td class="table-cell-right">
                            <span id="weekdayAndHolidayUriageYosan"
                                  data-cell-name="yosanUriageYosan"><?= h($numberFormat($yosanRow['売上予算'])) ?></span>
                                <?= $this->AspitFood->hidden("uriageYosan",
                                    ['id' => "weekdayAndHoliday_uriageYosan", 'value' => $yosanRow['売上予算']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <?php /* 月テーブルに構成比は無し */ ?>
                            </td>
                            <td class="table-cell-right">
                                <span id="weekdayAndHolidayPersonalCostRateLabel"><?= h($numberFormat($yosanRow['人件費率'], 1) . '%') ?></span>
                                <?= $this->AspitFood->hidden("personalCostRate",
                                    ['id' => "weekdayAndHoliday_personalCostRate", 'value' => $yosanRow['人件費率']]); ?>
                            </td>
                        </tr>
                        </tbody>
                        <thead class="simulator-detail-table">
                        <tr class="table-margin-row">
                            <td colspan="18">
                                <div class="flexbox-flex-end detail-table-arrow">
                                    <?php /* TODO：画像に置き換え */ ?>
                                    ↑
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td rowspan="2"></td>
                            <td rowspan="2">日数</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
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
                        <?php foreach ($weekdayAndHolidayData as $key => $row): ?>
                            <?php
                            $index++;
                            ?>
                            <tr data-index="<?= h($index) ?>">
                                <td class="table-cell-center">
                                    <span><?= h($dayTypeList[$key]) ?></span>
                                    <?= $this->AspitFood->hidden('rowKubun', ['id' => "weekdayAndHoliday_rowKubun_$index", 'value' => $key]) ?>
                                </td>
                                <td class="table-cell-center">
                                    <span><?= h($row['日数']) ?></span>
                                    <?= $this->AspitFood->hidden('dateCount', ['id' => "weekdayAndHoliday_dateCount_$index", 'value' => $row['日数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['売上'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $row['過去実績平均']['売上']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $row['過去実績平均']['予算']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $row['過去実績平均']['客数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['席数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $row['過去実績平均']['席数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $row['過去実績平均']['回転率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $row['過去実績平均']['客単価']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($row['過去実績平均']['達成率'], 2)) ?></span>%
                                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $row['過去実績平均']['達成率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-count display-none">
                                        <?= $this->AspitFood->text('yosanCustomerCountGrowRate', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['客数伸び率'], 1)),
                                             'data-item-name' => '客数伸び率',
                                             'data-int-digit' => '3',
                                             'data-dec-digit' => '1',
                                             'data-not-minus' => '0']); ?>
                                        %
                                    </div>
                                    <div class="label-customer-count">
                                        <span data-cell-name="labelCustomerCountGrowRate"><?= h($numberFormat($row['予算']['客数伸び率'], 1)) ?></span>%
                                        <?= $this->AspitFood->hidden('customerCountGrowRate',
                                            ['id' => "weekdayAndHoliday_customerCountGrowRate_$index", 'value' => h($row['予算']['客数伸び率'])]) ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-count display-none">
                                        <?= $this->AspitFood->text('yosanCustomerCount', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['客数'])),
                                             'data-item-name' => '客数',
                                             'data-int-digit' => '5',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-customer-count">
                                        <span data-cell-name="labelCustomerCount"><?= h($numberFormat($row['予算']['客数'])) ?></span>
                                        <?= $this->AspitFood->hidden('customerCount',
                                            ['id' => "weekdayAndHoliday_customerCount_$index", 'value' => h($numberFormat($row['予算']['客数']))]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-count display-none">
                                        <?= $this->AspitFood->text('yosanRotationRate', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['回転率'], 2)),
                                             'data-item-name' => '回転率',
                                             'data-int-digit' => '3',
                                             'data-dec-digit' => '2',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-customer-count">
                                        <span data-cell-name="labelRotationRate"><?= h($numberFormat($row['予算']['回転率'], 2)) ?></span>
                                        <?= $this->AspitFood->hidden('rotationRate',
                                            ['id' => "weekdayAndHoliday_rotationRate_$index", 'value' => h($row['予算']['回転率'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-tanka display-none">
                                        <?= $this->AspitFood->text('yosanCustomerTankaSubtract', 8,
                                            ['class'          => 'validate-target numeric-8',
                                             'value'          => h($numberFormat($row['予算']['客単価加減値'])),
                                             'data-item-name' => '客単価加減値',
                                             'data-int-digit' => '6',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '0']); ?>
                                        円
                                    </div>
                                    <div class="label-customer-tanka">
                                        <span data-cell-name="labelCustomerTankaSubtract"><?= h($numberFormat($row['予算']['客単価加減値'])) ?></span>円
                                        <?= $this->AspitFood->hidden('customerTankaSubtract',
                                            ['id' => "weekdayAndHoliday_customerTankaSubtract_$index", 'value' => h($row['予算']['客単価加減値'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-customer-tanka display-none">
                                        <?= $this->AspitFood->text('yosanCustomerTanka', 7,
                                            ['class'          => 'validate-target numeric-7',
                                             'value'          => h($numberFormat($row['予算']['客単価'])),
                                             'data-item-name' => '客単価',
                                             'data-int-digit' => '6',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-customer-tanka">
                                        <span data-cell-name="labelCustomerTanka"><?= h($numberFormat($row['予算']['客単価'])) ?></span>
                                        <?= $this->AspitFood->hidden('customerTanka',
                                            ['id' => "weekdayAndHoliday_customerTanka_$index", 'value' => h($row['予算']['客単価'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-kingaku display-none">
                                        <?= $this->AspitFood->text('yosanYosanGrowRate', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['予算伸び率'], 1)),
                                             'data-item-name' => '予算伸び率',
                                             'data-int-digit' => '3',
                                             'data-dec-digit' => '1',
                                             'data-not-minus' => '0']); ?>
                                        %
                                    </div>
                                    <div class="label-kingaku">
                                        <span data-cell-name="labelYosanGrowRate"><?= h($numberFormat($row['予算']['予算伸び率'], 1)) ?></span>%
                                        <?= $this->AspitFood->hidden('yosanGrowRate',
                                            ['id' => "weekdayAndHoliday_yosanGrowRate_$index", 'value' => h($row['予算']['予算伸び率'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <div class="input-kingaku display-none">
                                        <?= $this->AspitFood->text('yosanUriageYosan', 11,
                                            ['class'          => 'validate-target numeric-11',
                                             'value'          => h($numberFormat($row['予算']['売上予算'])),
                                             'data-item-name' => '売上予算',
                                             'data-int-digit' => '9',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                    </div>
                                    <div class="label-kingaku">
                                        <span data-cell-name="labelUriageYosan"><?= h($numberFormat($row['予算']['売上予算'])) ?></span>
                                        <?= $this->AspitFood->hidden('uriageYosan',
                                            ['id' => "weekdayAndHoliday_uriageYosan_$index", 'value' => h($row['予算']['売上予算'])]); ?>
                                    </div>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanRatio"><?= h($numberFormat($row['予算']['構成比'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('ratio',
                                        ['id' => "weekdayAndHoliday_ratio_$index", 'value' => $row['予算']['構成比']]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <?php if ($requestData['personalCostInputType'] === '2'): ?>
                                        <span data-cell-name="yosanPersonalCostRate"><?= h($numberFormat($row['予算']['人件費率'], 1) . '%') ?></span>
                                    <?php else: ?>
                                        <span data-cell-name="yosanPersonalCostRate"></span>
                                    <?php endif; ?>
                                    <?= $this->AspitFood->hidden("personalCostRate",
                                        ['id' => "weekdayAndHoliday_personalCostRate_$index", 'value' => $row['予算']['人件費率']]); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php /* ■ 日別予算を積み上げ ■ */ ?>
            <?php if ($dateData): ?>
                <?php
                $isUsing = $usingSimulatorName === 'date';
                ?>
                <div id="dateContainer">
                    <div id="dateDataTableHeaderContainer" class="display-none">
                        <?= $this->AspitFood->hidden('divideKubun', ['id' => 'divideKubun', 'value' => $monthYosanData['予算']['date']['日別割り振り区分']]) ?>
                        <?php /* ↓↓↓ヘッダ固定表示用↓↓↓ */ ?>
                        <table id="dateDataTableFixed" class="detail-table">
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
                                            <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                                <span>■日別予算を積み上げ</span>
                                                <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                            </div>
                                            <div class="flexbox-space-between">
                                                <div class="flexbox-flex-start">
                                                    <div id="divideByDayOfWeekFixed"
                                                         class="text-button meisai-button base-color">曜日別に割り振り
                                                    </div>
                                                    <div id="divideByWeekdayAndHolidayFixed"
                                                         class="text-button meisai-button base-color">平日・週末別に割り振り
                                                    </div>
                                                </div>
                                                <div class="flexbox-flex-end">
                                                    <div id="dataDeleteFixed"
                                                         data-simulator-name="date" data-simulator-id="4"
                                                         class="delete-button text-button meisai-button base-color">
                                                        当シミュレートデータを削除
                                                    </div>
                                                    <div id="dateUsingFixed"
                                                         class="using-button text-button meisai-button base-color">
                                                        確定時に当予算を採用する
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                                <span>■日別予算を積み上げ</span>
                                                <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="getsudo" rowspan="2" colspan="2">月度</td>
                                <td colspan="7" class="table-cell-light-color">
                                    <span>過去実績平均</span>
                                    <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
                            </span>
                                </td>
                                <td colspan="9">
                                    <div class="flexbox-space-between">
                                        <div><?php /* レイアウト調整用 */ ?></div>
                                        <div>予算</div>
                                        <div data-prefix="dateDetailToggleButton" data-is-fixed="true"
                                             data-target-table-id="#dateDataTable">
                                            <?= $this->AspitFood->toggleTriangleIcons('dateDetailToggleButton_fixed') ?>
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
                            $yosanRow = $monthYosanData['予算']['date'];
                            ?>
                            <tr>
                                <td class="getsudo table-cell-center" colspan="2">
                                    <span><?= h($monthYosanData['月度']) ?></span>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['売上'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $oldRow['予算']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $oldRow['客数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['席数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $oldRow['席数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $oldRow['回転率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $oldRow['客単価']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span><?= h($numberFormat($oldRow['達成率'], 2)) ?></span>%
                                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $oldRow['達成率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerCountGrowRate"><?= h($numberFormat($yosanRow['客数伸び率'], 1)) ?></span>%
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerCount"><?= h($numberFormat($yosanRow['客数'])) ?></span>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanRotationRate"><?= h($numberFormat($yosanRow['回転率'], 2)) ?></span>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerTankaSubtract"><?= h($numberFormat($yosanRow['客単価加減値'])) ?></span>円
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanCustomerTanka"><?= h($numberFormat($yosanRow['客単価'])) ?></span>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanYosanGrowRate"><?= h($numberFormat($yosanRow['予算伸び率'], 1)) ?></span>%
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanUriageYosan"><?= h($numberFormat($yosanRow['売上予算'])) ?></span>
                                </td>
                                <td class="table-cell-right">
                                    <?php /* 月テーブルに構成比は無し */ ?>
                                </td>
                                <td class="table-cell-right">
                                    <span id="datePersonalCostRateLabelFixed"><?= h($numberFormat($yosanRow['人件費率'], 1) . '%') ?></span>
                                </td>
                            </tr>
                            </tbody>
                            <thead class="simulator-detail-table">
                            <tr class="table-margin-row">
                                <td colspan="18">
                                    <div class="flexbox-space-between">
                                        <div id="date_detailLabelFixed">
                                            曜日別に割り振り
                                        </div>
                                        <div class="detail-table-arrow">
                                            <?php /* TODO：画像に置き換え */ ?>
                                            ↑
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </div>
                    <?php /* ↑↑↑ヘッダ固定表示用↑↑↑ */ ?>
                    <table id="dateDataTable" class="detail-table">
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
                                        <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                            <span>■日別予算を積み上げ</span>
                                            <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                        </div>
                                        <div class="flexbox-space-between">
                                            <div class="flexbox-flex-start">
                                                <div id="divideByDayOfWeek"
                                                     class="text-button meisai-button base-color">
                                                    曜日別に割り振り
                                                </div>
                                                <div id="divideByWeekdayAndHoliday"
                                                     class="text-button meisai-button base-color">平日・週末別に割り振り
                                                </div>
                                            </div>
                                            <div class="flexbox-flex-end">
                                                <div id="dateDelete"
                                                     data-simulator-name="date" data-simulator-id="4"
                                                     class="delete-button text-button meisai-button base-color">
                                                    当シミュレートデータを削除
                                                </div>
                                                <div id="dateUsing"
                                                     class="using-button text-button meisai-button base-color">
                                                    確定時に当予算を採用する
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-title flexbox-flex-start <?= $isUsing ? 'using-simulator' : '' ?>">
                                            <span>■日別予算を積み上げ</span>
                                            <span class="using-label <?= $isUsing ? '' : 'display-none' ?>">採用中</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="getsudo" rowspan="2" colspan="2">月度</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
                            </span>
                            </td>
                            <td colspan="9">
                                <div class="flexbox-space-between">
                                    <div><?php /* レイアウト調整用 */ ?></div>
                                    <div>予算</div>
                                    <div data-prefix="dateDetailToggleButton" data-is-fixed="true"
                                         data-target-table-id="#dateDataTable">
                                        <?= $this->AspitFood->toggleTriangleIcons('dateDetailToggleButton') ?>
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
                        $yosanRow = $monthYosanData['予算']['date'];
                        ?>
                        <tr>
                            <td class="getsudo table-cell-center" colspan="2">
                                <span><?= h($monthYosanData['月度']) ?></span>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['売上'])) ?></span>
                                <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['予算'])) ?></span>
                                <?= $this->AspitFood->hidden('oldYosan', ['value' => $oldRow['予算']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $oldRow['客数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['席数'])) ?></span>
                                <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $oldRow['席数']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $oldRow['回転率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $oldRow['客単価']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span><?= h($numberFormat($oldRow['達成率'], 2)) ?></span>%
                                <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $oldRow['達成率']]) ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerCountGrowRate"><?= h($numberFormat($yosanRow['客数伸び率'], 1)) ?></span>%
                                <?= $this->AspitFood->hidden("customerCountGrowRate",
                                    ['id' => "date_customerCountGrowRate", 'value' => $yosanRow['客数伸び率']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerCount"><?= h($numberFormat($yosanRow['客数'])) ?></span>
                                <?= $this->AspitFood->hidden("customerCount",
                                    ['id' => "date_customerCount", 'value' => $yosanRow['客数']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanRotationRate"><?= h($numberFormat($yosanRow['回転率'], 2)) ?></span>
                                <?= $this->AspitFood->hidden("rotationRate",
                                    ['id' => "date_rotationRate", 'value' => $yosanRow['回転率']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerTankaSubtract"><?= h($numberFormat($yosanRow['客単価加減値'])) ?></span>円
                                <?= $this->AspitFood->hidden("customerTankaSubtract",
                                    ['id' => "date_customerTankaSubtract", 'value' => $yosanRow['客単価加減値']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanCustomerTanka"><?= h($numberFormat($yosanRow['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden("customerTanka",
                                    ['id' => "date_customerTanka", 'value' => $yosanRow['客単価']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span data-cell-name="yosanYosanGrowRate"><?= h($numberFormat($yosanRow['予算伸び率'], 1)) ?></span>%
                                <?= $this->AspitFood->hidden("yosanGrowRate",
                                    ['id' => "date_yosanGrowRate", 'value' => $yosanRow['予算伸び率']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <span id="dateUriageYosan"
                                      data-cell-name="yosanUriageYosan"><?= h($numberFormat($yosanRow['売上予算'])) ?></span>
                                <?= $this->AspitFood->hidden("uriageYosan",
                                    ['id' => "date_uriageYosan", 'value' => $yosanRow['売上予算']]); ?>
                            </td>
                            <td class="table-cell-right">
                                <?php /* 月テーブルに構成比は無し */ ?>
                            </td>
                            <td class="table-cell-right">
                                <span id="datePersonalCostRateLabel"><?= h($numberFormat($yosanRow['人件費率'], 1) . '%') ?></span>
                                <?= $this->AspitFood->hidden("personalCostRate",
                                    ['id' => "date_personalCostRate", 'value' => $yosanRow['人件費率']]); ?>
                            </td>
                        </tr>
                        </tbody>
                        <thead class="simulator-detail-table">
                        <tr class="table-margin-row">
                            <td colspan="18">
                                <div class="flexbox-space-between">
                                    <div id="date_detailLabel">
                                        曜日別に割り振り
                                    </div>
                                    <div class="detail-table-arrow">
                                        <?php /* TODO：画像に置き換え */ ?>
                                        ↑
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td rowspan="2">日付</td>
                            <td rowspan="2">曜日</td>
                            <td colspan="7" class="table-cell-light-color">
                                <span>過去実績平均</span>
                                <span class="label-target-getsudo-range">
                                (<?= h(date_create_immutable($requestData['targetGetsudoFromYM'] . '/01')->format('Y年m月度')) ?>
                                ～
                                <?= h(date_create_immutable($requestData['targetGetsudoToYM'] . '/01')->format('Y年m月度')) ?>)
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
                        $divideKubun = $monthYosanData['予算']['date']['日別割り振り区分'] === '1' ? '曜日別' : '平日週末別';
                        ?>
                        <?php foreach ($dateData as $row): ?>
                            <?php
                            $dayOfWeekClass = '';
                            if ($row['曜日区分'] - 1 === array_search('日', DateTimeUtility::WEEKDAYS_SHORT)) {
                                $dayOfWeekClass = 'label-sunday';
                            } elseif ($row['曜日区分'] - 1 === array_search('土', DateTimeUtility::WEEKDAYS_SHORT)) {
                                $dayOfWeekClass = 'label-saturday';
                            }
                            $index++;
                            ?>
                            <tr data-index="<?= h($index) ?>"
                                class="day-of-week-<?= h($row['曜日区分']) ?> weekday-and-holiday-<?= h($row['平日週末区分']) ?>">
                                <td class="table-cell-center">
                                    <span><?= h($row['売上年月日']) ?></span>
                                    <?= $this->AspitFood->hidden('rowKubun', ['id' => "date_rowKubun_$index", 'value' => $row['年月日'] . $row['曜日区分']]) ?>
                                </td>
                                <td class="table-cell-center">
                                <span class="<?= h($dayOfWeekClass) ?>">
                                    <?= h(DateTimeUtility::WEEKDAYS_SHORT[$row['曜日区分'] - 1]) ?>
                                </span>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldUriage"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['売上'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $row['過去実績平均'][$divideKubun]['売上']]) ?>
                                    <?= $this->AspitFood->hidden('oldUriageByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['売上']]) ?>
                                    <?= $this->AspitFood->hidden('oldUriageByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['売上']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldYosan"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['予算'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $row['過去実績平均'][$divideKubun]['予算']]) ?>
                                    <?= $this->AspitFood->hidden('oldYosanByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['予算']]) ?>
                                    <?= $this->AspitFood->hidden('oldYosanByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['予算']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldCustomerCount"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['客数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $row['過去実績平均'][$divideKubun]['客数']]) ?>
                                    <?= $this->AspitFood->hidden('oldCustomerCountByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['客数']]) ?>
                                    <?= $this->AspitFood->hidden('oldCustomerCountByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['客数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldSeatCount"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['席数'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $row['過去実績平均'][$divideKubun]['席数']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldRotationRate"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $row['過去実績平均'][$divideKubun]['回転率']]) ?>
                                    <?= $this->AspitFood->hidden('oldRotationRateByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['回転率']]) ?>
                                    <?= $this->AspitFood->hidden('oldRotationRateByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['回転率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldCustomerTanka"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $row['過去実績平均'][$divideKubun]['客単価']]) ?>
                                    <?= $this->AspitFood->hidden('oldCustomerTankaByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['客単価']]) ?>
                                    <?= $this->AspitFood->hidden('oldCustomerTankaByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['客単価']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="oldCompleteRate"><?= h($numberFormat($row['過去実績平均'][$divideKubun]['達成率'], 2)) ?></span>%
                                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $row['過去実績平均'][$divideKubun]['達成率']]) ?>
                                    <?= $this->AspitFood->hidden('oldCompleteRateByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['達成率']]) ?>
                                    <?= $this->AspitFood->hidden('oldCompleteRateByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['達成率']]) ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="labelCustomerCountGrowRate"><?= h($numberFormat($row['予算']['客数伸び率'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('customerCountGrowRate',
                                        ['id' => "date_customerCountGrowRate_$index", 'value' => h($numberFormat($row['予算']['客数伸び率'], 1))]); ?>
                                    <?= $this->AspitFood->hidden('yosanCustomerCountGrowRate', ['value' => h($numberFormat($row['予算']['客数伸び率'], 1))]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <?php if ($yosanShoninStatus !== '2'): ?>
                                        <?= $this->AspitFood->text('yosanCustomerCount', 6,
                                            ['class'          => 'validate-target numeric-6',
                                             'value'          => h($numberFormat($row['予算']['客数'])),
                                             'data-date-flag' => '1',
                                             'data-item-name' => '客数',
                                             'data-int-digit' => '5',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                        <?= $this->AspitFood->hidden('customerCount',
                                            ['id' => "date_customerCount_$index", 'value' => h($numberFormat($row['予算']['客数']))]); ?>
                                    <?php else: ?>
                                        <span data-cell-name="labelCustomerCount"><?= h($numberFormat($row['予算']['客数'])) ?></span>%
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="labelRotationRate"><?= h($numberFormat($row['予算']['回転率'], 2)) ?></span>
                                    <?= $this->AspitFood->hidden('rotationRate',
                                        ['id' => "date_rotationRate_$index", 'value' => h($numberFormat($row['予算']['回転率'], 2))]); ?>
                                    <?= $this->AspitFood->hidden('yosanRotationRate', ['value' => h($numberFormat($row['予算']['回転率'], 2))]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="labelCustomerTankaSubtract"><?= h($numberFormat($row['予算']['客単価加減値'])) ?></span>円
                                    <?= $this->AspitFood->hidden('customerTankaSubtract',
                                        ['id' => "date_customerTankaSubtract_$index", 'value' => h($numberFormat($row['予算']['客単価加減値']))]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="labelCustomerTanka"><?= h($numberFormat($row['予算']['客単価'])) ?></span>
                                    <?= $this->AspitFood->hidden('customerTanka',
                                        ['id' => "date_customerTanka_$index", 'value' => h($numberFormat($row['予算']['客単価']))]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="labelYosanGrowRate"><?= h($numberFormat($row['予算']['予算伸び率'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('yosanGrowRate',
                                        ['id' => "date_yosanGrowRate_$index", 'value' => h($numberFormat($row['予算']['予算伸び率'], 1))]); ?>
                                    <?= $this->AspitFood->hidden('yosanYosanGrowRate', ['value' => h($numberFormat($row['予算']['予算伸び率'], 1))]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <?php if ($yosanShoninStatus !== '2'): ?>
                                        <?= $this->AspitFood->text('yosanUriageYosan', 11,
                                            ['class'          => 'validate-target numeric-11',
                                             'value'          => h($numberFormat($row['予算']['売上予算'])),
                                             'data-date-flag' => '1',
                                             'data-item-name' => '売上予算',
                                             'data-int-digit' => '9',
                                             'data-dec-digit' => '0',
                                             'data-not-minus' => '1']); ?>
                                        <?= $this->AspitFood->hidden('uriageYosan',
                                            ['id' => "date_uriageYosan_$index", 'value' => h($numberFormat($row['予算']['売上予算']))]); ?>
                                    <?php else: ?>
                                        <span data-cell-name="labelUriageYosan"><?= h($numberFormat($row['予算']['売上予算'])) ?></span>%
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanRatio"><?= h($numberFormat($row['予算']['構成比'], 1)) ?></span>%
                                    <?= $this->AspitFood->hidden('ratio',
                                        ['id' => "date_ratio_$index", 'value' => $row['予算']['構成比']]); ?>
                                </td>
                                <td class="table-cell-right">
                                    <span data-cell-name="yosanPersonalCostRate"><?= h($numberFormat($row['予算']['人件費率'], 1) . '%') ?></span>
                                    <?= $this->AspitFood->hidden("personalCostRate",
                                        ['id' => "date_personalCostRate_$index", 'value' => $row['予算']['人件費率']]); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div id="remarksTextareaContainer">
                <div>備考欄</div>
                <?= $this->AspitFood->textarea("simulatorRemarks", 5,
                    ['id' => 'simulatorRemarks', 'value' => $monthYosanData['過去実績平均']['備考']]) ?>
            </div>
        </div>
        <?php if ($personalCostData): ?>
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
                                         'value'          => h($numberFormat($row['人数'])),
                                         'data-item-name' => '人数',
                                         'data-int-digit' => '4',
                                         'data-dec-digit' => '0',
                                         'data-not-minus' => '1']); ?>
                                <?php else: ?>
                                    <span><?= h($numberFormat($row['人数'])) ?></span>%
                                <?php endif; ?>
                                人
                            </td>
                            <td class="cost-by-hour">
                                <?php if ($yosanShoninStatus !== '2'): ?>
                                    <?= $this->AspitFood->text('costByHour', 6,
                                        ['id'             => "personalCost_costByHour_$index",
                                         'class'          => 'validate-target numeric-6',
                                         'value'          => h($numberFormat($row['平均時給'])),
                                         'data-item-name' => '平均時給',
                                         'data-int-digit' => '5',
                                         'data-dec-digit' => '0',
                                         'data-not-minus' => '1']); ?>
                                <?php else: ?>
                                    <span><?= h($numberFormat($row['平均時給'])) ?></span>%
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
                                    <span><?= h($row['平均時間']) ?></span>%
                                <?php endif; ?>
                                時間
                            </td>
                            <td class="cost-by-date table-cell-right">
                                ￥<span data-cell-name="costByDay"><?= h($row['1日あたりの金額']); ?></span>
                                <?= $this->AspitFood->hidden('costByDay',
                                    ['id' => "personalCost_costByDay_$index", 'value' => h($row['1日あたりの金額'])]); ?>
                            </td>
                            <td class="calculate-cost table-cell-right">
                                ￥<span data-cell-name="kingaku"><?= h($row['概算金額']); ?></span>
                                <?= $this->AspitFood->hidden('kingaku',
                                    ['id' => "personalCost_kingaku_$index", 'value' => h($row['概算金額'])]); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="table-margin-cell" colspan="4"></td>
                        <td class="total-label">合計</td>
                        <td class="cost-by-date table-cell-right">
                            ￥<span id="totalCostByDay"><?= h($totalCostByDay) ?></span>
                        </td>
                        <td class="calculate-cost table-cell-right">
                            ￥<span id="totalKingaku"><?= h($totalKingaku) ?></span>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <?php /* 渡す必要のある入力値はhidden値にセットされるので、入力値以外に必要なもののみ渡すこと。 */ ?>
    <?= $this->AspitFood->hidden('kigyoCode', ['id' => 'kigyoCode', 'value' => (int)substr($requestData['tenpoPkey'], 0, 8)]) ?>
    <?= $this->AspitFood->hidden('tenpoCode', ['id' => 'tenpoCode', 'value' => (int)substr($requestData['tenpoPkey'], 8, 4)]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateYM', ['id' => 'yosanCalculateYM', 'value' => $requestData['yosanCalculateYM']]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateFromYMD', ['id' => 'yosanCalculateFromYMD', 'value' => $requestData['yosanCalculateFromYMD']]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateToYMD', ['id' => 'yosanCalculateToYMD', 'value' => $requestData['yosanCalculateToYMD']]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateNendo', ['id' => 'yosanCalculateNendo', 'value' => $requestData['yosanCalculateNendo']]) ?>
    <?= $this->AspitFood->hidden('yosanShoninStatus', ['id' => 'yosanShoninStatus', 'value' => $yosanShoninStatus]) ?>
    <?= $this->AspitFood->hidden('usingSimulatorName', ['id' => 'usingSimulatorName', 'value' => $usingSimulatorName]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateDateCount', ['id' => 'yosanCalculateDateCount', 'value' => $calculateDateCount]) ?>
    <?= $this->AspitFood->hidden('targetDateCount', ['id' => 'targetDateCount', 'value' => $requestData['targetDateCount']]) ?>
    <?= $this->AspitFood->hidden('targetGetsudoRange', ['id' => 'targetGetsudoRange', 'value' => $requestData['targetGetsudoRange']]) ?>
    <?= $this->AspitFood->hidden('viewPersonalCostTable', ['id' => 'viewPersonalCostTable', 'value' => $requestData['viewPersonalCostTable']]) ?>
    <?= $this->AspitFood->hidden('personalCostInputType', ['id' => 'personalCostInputType', 'value' => $requestData['personalCostInputType']]) ?>
    <?= $this->AspitFood->hidden('requestFromTff160', ['id' => 'requestFromTff160', 'value' => $requestData['requestFromTff160']]) ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>