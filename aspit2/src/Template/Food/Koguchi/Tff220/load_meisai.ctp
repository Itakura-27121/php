<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「売上予算シミュレータ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $monthYosanData
 * @var array         $monthYosanDirectInputData
 * @var array         $dayOfWeekData
 * @var array         $weekdayAndHolidayData
 * @var array         $dateData
 * @var array         $personalCostData
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */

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

/* 定数 */
const OLD_COL_SPAN = 7;
const YOSAN_COL_SPAN = 9;
const TOTAL_COL_SPAN = 18;
const PERSONAL_COL_SPAN = 7;

//TODO：各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO：テキストボックスの最大桁数は適当。要確認。
?>

<?php if ($monthYosanData): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai_head" class="flexbox-flex-end">
        <div id="buttonOpenWindowTar200" class="text-button meisai-command-button">予算実績表(曜日別)</div>
        <div id="buttonOpenWindowTar210" class="text-button meisai-command-button">予算実績表(月別)</div>
        <div id="buttonOpenWindowTar150" class="text-button meisai-command-button">客層別売上</div>
    </div>

    <div class="flexbox-flex-start">
        <div id="detailArea_loadMeisai_body">
            <?php if ($monthYosanDirectInputData): ?>
                <table class="detail-table">
                    <thead>
                    <tr>
                        <td class="simulator-header" colspan="<?= h(TOTAL_COL_SPAN); ?>">
                            <div class="simulator-header">
                                <div class="flexbox-space-between">
                                    <div class="table-title flexbox-flex-start">
                                        ■月予算から曜日別に割り振り
                                    </div>
                                    <div class="flexbox-flex-end">
                                        <div class="text-button meisai-button">当シミュレートデータを削除</div>
                                        <div class="text-button meisai-button">確定時に当予算を採用する</div>
                                    </div>
                                </div>
                                <div class="flexbox-space-between">
                                    <div class="flexbox-flex-start">
                                        <div class="text-button meisai-button">当予算を日割で再計算</div>
                                        <div class="text-button meisai-button">当予算を曜日別平均割で再計算</div>
                                    </div>
                                    <div class="flexbox-flex-end">
                                        入力項目：
                                        <?= $this->AspitFood->radio('monthYosanDirectInput_inputType',
                                            ['1' => '客数と金額', '2' => '客単価と金額', '3' => '客数と客単価'], ['value' => '1']); ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="getsudo" rowspan="2" colspan="2">月度</td>
                        <?php //TODO：月度セット ?>
                        <td colspan="<?= h(OLD_COL_SPAN) ?>">
                            <span>過去実績平均</span>
                            <span class="label-target-getsudo-range">(YYYY年MM月度～YYYY年MM月度)</span>
                        </td>
                        <td colspan="<?= h(YOSAN_COL_SPAN) ?>">
                            <div class="table-cell-center">予算</div>
                            <div id="monthYosanDirectInputDetailToggleButton"
                                 class="toggle-button transform-180 table-cell-right"></div>
                        </td>
                    </tr>
                    <tr>
                        <td class="old-uriage">売上</td>
                        <td class="old-yosan">予算</td>
                        <td class="old-customer-count">客数</td>
                        <td class="old-seat-count">席数</td>
                        <td class="old-rotation-rate">回転率</td>
                        <td class="old-customer-tanka">客単価</td>
                        <td class="old-complete-rate">達成率</td>
                        <td class="yosan-customer-count-grow-rate" colspan="2">客数伸び率</td>
                        <td class="yosan-rotation-rate">回転率</td>
                        <td class="yosan-customer-tanka-subtract" colspan="2">客単価加減値</td>
                        <td class="yosan-grow-rate">予算伸び率</td>
                        <td class="yosan-uriage">売上予算</td>
                        <td class="yosan-ratio">構成比</td>
                        <td class="yosan-personal-cost-rate">人件費率</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $row = $monthYosanData['monthYosanDirectInput']; ?>
                    <tr>
                        <td class="getsudo table-cell-center" colspan="2">
                            <span><?= h($row['月度']) ?></span>
                        </td>
                        <td class="old-uriage table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['売上'])) ?></span>
                        </td>
                        <td class="old-yosan table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['予算'])) ?></span>
                        </td>
                        <td class="old-customer-count table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['客数'])) ?></span>
                        </td>
                        <td class="old-seat-count table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['席数'])) ?></span>
                        </td>
                        <td class="old-rotation-rate table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['回転率'], 1)) ?></span>
                        </td>
                        <td class="old-customer-tanka table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['客単価'])) ?></span>
                        </td>
                        <td class="old-complete-rate table-cell-right">
                            <span><?= h($numberFormat($row['過去実績平均']['達成率'], 1)) ?>%</span>
                        </td>
                        <td class="yosan-customer-count-grow-rate-left table-cell-right">
                            <div class="input-customer-count">
                                <?= $this->AspitFood->text('customerCountGrowRate', 5,
                                    ['id' => 'input_monthYosanDirectInput_customerCountGrowRate', 'class' => 'numeric-5', 'value' => h($numberFormat($row['予算']['客数伸び率'], 1))]); ?>
                                %
                            </div>
                            <div class="label-customer-count">
                                <span><?= h($numberFormat($row['予算']['客数伸び率'], 1)) ?>%</span>
                                <?php /* TODO：確定時、テキスト表示ならhidden値に値を移し替えてリクエスト（カンマ除去してから）。そうでなければそのままリクエスト。 */ ?>
                                <?= $this->AspitFood->hidden('customerCountGrowRate',
                                    ['id' => 'monthYosanDirectInput_customerCountGrowRate', 'value' => h($row['予算']['客数伸び率'])]) ?>
                            </div>
                        </td>
                        <td class="yosan-customer-count-grow-rate-right table-cell-right">
                            <div class="input-customer-count">
                                <?= $this->AspitFood->text('customerCount', 5,
                                    ['id' => 'input_monthYosanDirectInput_customerCount', 'class' => 'numeric-5', 'value' => h($numberFormat($row['予算']['客数']))]); ?>
                            </div>
                            <div class="label-customer-count">
                                <span><?= h($numberFormat($row['予算']['客数'])) ?></span>
                                <?= $this->AspitFood->hidden('customerCount',
                                    ['id' => 'monthYosanDirectInput_customerCount', 'value' => h($numberFormat($row['予算']['客数']))]); ?>
                            </div>
                        </td>
                        <td class="yosan-rotation-rate table-cell-right">
                            <div class="input-customer-count">
                                <?= $this->AspitFood->text('rotationRate', 5,
                                    ['id' => 'input_monthYosanDirectInput_rotationRate', 'class' => 'numeric-5', 'value' => h($numberFormat($row['予算']['回転率'], 1))]); ?>
                            </div>
                            <div class="label-customer-count">
                                <span><?= h($numberFormat($row['予算']['回転率'], 1)) ?></span>
                                <?= $this->AspitFood->hidden('rotationRate',
                                    ['id' => 'monthYosanDirectInput_rotationRate', 'value' => h($row['予算']['回転率'])]); ?>
                            </div>
                        </td>
                        <td class="yosan-customer-tanka-subtract-left table-cell-right">
                            <div class="input-customer-tanka">
                                <?= $this->AspitFood->text('customerTankaSubtract', 5,
                                    ['id' => 'input_monthYosanDirectInput_customerTankaSubtract', 'class' => 'numeric-5', 'value' => h($numberFormat($row['予算']['客単価加減値']))]); ?>
                                円
                            </div>
                            <div class="label-customer-tanka">
                                <span><?= h($numberFormat($row['予算']['客単価加減値'])) ?>円</span>
                                <?= $this->AspitFood->hidden('customerTankaSubtract',
                                    ['id' => 'monthYosanDirectInput_customerTankaSubtract', 'value' => h($row['予算']['客単価加減値'])]); ?>
                            </div>
                        </td>
                        <td class="yosan-customer-tanka-subtract-right table-cell-right">
                            <div class="input-customer-tanka">
                                <?= $this->AspitFood->text('customerTanka', 5,
                                    ['id' => 'input_monthYosanDirectInput_customerTanka', 'class' => 'numeric-5', 'value' => h($numberFormat($row['予算']['客単価']))]); ?>
                            </div>
                            <div class="label-customer-tanka">
                                <span><?= h($numberFormat($row['予算']['客単価'])) ?></span>
                                <?= $this->AspitFood->hidden('customerTanka',
                                    ['id' => 'monthYosanDirectInput_customerTanka', 'value' => h($row['予算']['客単価'])]); ?>
                            </div>
                        </td>
                        <td class="yosan-grow-rate table-cell-right">
                            <div class="input-kingaku">
                                <?= $this->AspitFood->text('yosanGrowRate', 5,
                                    ['id' => 'input_monthYosanDirectInput_yosanGrowRate', 'class' => 'numeric-5', 'value' => h($numberFormat($row['予算']['予算伸び率'], 1))]); ?>
                                %
                            </div>
                            <div class="label-kingaku">
                                <span><?= h($numberFormat($row['予算']['予算伸び率'], 1)) ?>%</span>
                                <?= $this->AspitFood->hidden('yosanGrowRate',
                                    ['id' => 'monthYosanDirectInput_yosanGrowRate', 'value' => h($row['予算']['予算伸び率'])]); ?>
                            </div>
                        </td>
                        <td class="yosan-uriage table-cell-right">
                            <div class="input-kingaku">
                                <?= $this->AspitFood->text('uriageYosan', 9,
                                    ['id' => 'input_monthYosanDirectInput_uriageYosan', 'class' => 'numeric-9', 'value' => h($numberFormat($row['予算']['売上予算']))]); ?>
                            </div>
                            <div class="label-kingaku">
                                <span><?= h($numberFormat($row['予算']['売上予算'])) ?></span>
                                <?= $this->AspitFood->hidden('uriageYosan',
                                    ['id' => 'monthYosanDirectInput_uriageYosan', 'value' => h($row['予算']['売上予算'])]); ?>
                            </div>
                        </td>
                        <td class="yosan-ratio table-cell-right">
                            <span><?= h($numberFormat($row['予算']['構成比'], 1)) ?>%</span>
                        </td>
                        <td class="yosan-personal-cost-rate table-cell-right">
                            <span><?= h($numberFormat($row['予算']['人件費率'], 1)) ?></span>
                        </td>
                    </tr>
                    </tbody>
                    <thead class="month-yosan-direct-input-detail-table">
                    <tr class="table-margin-row">
                        <td colspan="<?= h(TOTAL_COL_SPAN) ?>">
                            <div class="flexbox-space-between">
                                <div id="monthYosanDirectInput_detailLabel" class="flexbox-flex-start">
                                    <?php /* TODO：jsで文言制御 */ ?>
                                    月予算を曜日別平均割で再計算
                                </div>
                                <div class="flexbox-flex-end detail-table-arrow">
                                    <?php /* TODO：画像に置き換え */ ?>
                                    ⇣
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="day-of-week">曜日</td>
                        <td class="date-count">日数</td>
                        <td class="old-uriage">売上</td>
                        <td class="old-yosan">予算</td>
                        <td class="old-customer-count">客数</td>
                        <td class="old-seat-count">席数</td>
                        <td class="old-rotation-rate">回転率</td>
                        <td class="old-customer-tanka">客単価</td>
                        <td class="old-complete-rate">達成率</td>
                        <td class="yosan-customer-count-grow-rate" colspan="2">客数伸び率</td>
                        <td class="yosan-rotation-rate">回転率</td>
                        <td class="yosan-customer-tanka-subtract" colspan="2">客単価加減値</td>
                        <td class="yosan-grow-rate">予算伸び率</td>
                        <td class="yosan-uriage">売上予算</td>
                        <td class="yosan-ratio">構成比</td>
                        <td class="yosan-personal-cost-rate">人件費率</td>
                    </tr>
                    </thead>
                    <tbody class="month-yosan-direct-input-detail-table">
                    <?php foreach ($monthYosanDirectInputData as $row): ?>
                        <?php
                        $dayOfWeekClass = '';
                        if ($row['曜日'] === '日') {
                            $dayOfWeekClass = 'label-sunday';
                        } else {
                            $dayOfWeekClass = 'label-saturday';
                        }
                        ?>
                        <tr>
                            <td class="day-of-week table-cell-center">
                                <span class="<?= h($dayOfWeekClass) ?>">
                                    <?= h($row['曜日']) ?>
                                </span>
                            </td>
                            <td class="date-count table-cell-center">
                                <span><?= h($row['日数']) ?></span>
                            </td>
                            <td class="old-uriage table-cell-right">
                                <span><?= h($row['過去実績平均']['売上']) ?></span>
                            </td>
                            <td class="old-yosan table-cell-right">
                                <span><?= h($row['過去実績平均']['予算']) ?></span>
                            </td>
                            <td class="old-customer-count table-cell-right">
                                <span><?= h($row['過去実績平均']['客数']) ?></span>
                            </td>
                            <td class="old-seat-count table-cell-right">
                                <span><?= h($row['過去実績平均']['席数']) ?></span>
                            </td>
                            <td class="old-rotation-rate table-cell-right">
                                <span><?= h($row['過去実績平均']['回転率']) ?></span>
                            </td>
                            <td class="old-customer-tanka table-cell-right">
                                <span><?= h($row['過去実績平均']['客単価']) ?></span>
                            </td>
                            <td class="old-complete-rate table-cell-right">
                                <span><?= h($row['過去実績平均']['達成率']) ?>%</span>
                            </td>
                            <td class="yosan-customer-count-grow-rate-left table-cell-right">
                                <span><?= h($row['予算']['客数伸び率']) ?>%</span>
                            </td>
                            <td class="yosan-customer-count-grow-rate-right table-cell-right">
                                <span><?= h($row['予算']['客数']) ?></span>
                            </td>
                            <td class="yosan-rotation-rate table-cell-right">
                                <span><?= h($row['予算']['回転率']) ?></span>
                            </td>
                            <td class="yosan-customer-tanka-subtract-left table-cell-right">
                                <span><?= h($row['予算']['客単価加減値']) ?>円</span>
                            </td>
                            <td class="yosan-customer-tanka-subtract-right table-cell-right">
                                <span><?= h($row['予算']['客単価']) ?></span>
                            </td>
                            <td class="yosan-grow-rate table-cell-right">
                                <span><?= h($row['予算']['予算伸び率']) ?>%</span>
                            </td>
                            <td class="yosan-uriage table-cell-right">
                                <span><?= h($row['予算']['売上予算']) ?></span>
                            </td>
                            <td class="yosan-ratio table-cell-right">
                                <span><?= h($row['予算']['構成比']) ?>%</span>
                            </td>
                            <td class="yosan-personal-cost-rate table-cell-right">
                                <span><?= h($row['予算']['人件費率']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php /* TODO：js側で表示制御 */ ?>
        <div id="detailArea_personalCost">
            <table id="PersonalCostTable" class="detail-table">
                <thead>
                <tr>
                    <td class="simulator-header" colspan="<?= h(PERSONAL_COL_SPAN); ?>">
                        <div>人件費概算入力表</div>
                    </td>
                </tr>
                <tr>
                    <td class="date-type"></td>
                    <td class="person-count">人数</td>
                    <td class="cost-by-hour">平均時給</td>
                    <td class="date-count">日数</td>
                    <td class="average-time">平均時間</td>
                    <td class="cost-by-date">1日あたりの金額</td>
                    <td class="calculate-cost">概算金額</td>
                </tr>
                <tbody>
                <?php $index = 0; ?>
                <?php foreach ($personalCostData as $key => $row): ?>
                    <?php if ($key === '合計'): ?>
                        <tr>
                            <td class="table-margin-cell" colspan="<?= h(PERSONAL_COL_SPAN - 3); ?>"></td>
                            <td class="base-color">
                                <?= h($key); ?>
                            </td>
                            <td class="cost-by-date table-cell-right">
                                ￥<?= h($row['1日あたりの金額']); ?>
                            </td>
                            <td class="calculate-cost table-cell-right">
                                ￥<?= h($row['概算金額']); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $index++; ?>
                        <tr>
                            <td class="date-type">
                                <?= h($key); ?>
                            </td>
                            <td class="person-count">
                                <?= $this->AspitFood->text('personCost_personCount', 5,
                                    ['id' => "personalCost_personCount_$index", 'class' => 'numeric-5', 'value' => h($numberFormat($row['人数']))]); ?>
                                人
                            </td>
                            <td class="cost-by-hour">
                                <?= $this->AspitFood->text('personCost_costByHour', 5,
                                    ['id' => "personalCost_costByHour_$index", 'class' => 'numeric-5', 'value' => h($numberFormat($row['平均時給']))]); ?>
                                円
                            </td>
                            <td class="date-count table-cell-right">
                                <?= h($row['日数']); ?>
                            </td>
                            <td class="average-time">
                                <?= $this->AspitFood->text('personCost_averageTime', 2,
                                    ['id' => "personalCost_averageTime_$index", 'class' => 'numeric-2', 'value' => h($row['平均時間'])]); ?>
                                時間
                            </td>
                            <td class="cost-by-date table-cell-right">
                                ￥<?= h($row['1日あたりの金額']); ?>
                            </td>
                            <td class="calculate-cost table-cell-right">
                                ￥<?= h($row['概算金額']); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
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

    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>