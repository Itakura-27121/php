<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Koguchi\Item\Tff220Define;
use App\View\AspitFoodView;

/**
 * 「売上予算シミュレータ」の明細画面の日別テーブル部品のCTPファイル。
 * ※load_meisai.ctp から include される。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var array         $requestData
 * @var string        $yosanShoninStatus
 * @var array         $monthYosanData
 * @var array         $dateData
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
?>

<div id="dateContainer">
    <div id="date_cellColorInformationContainer" class="flexbox-flex-start display-none">
        <div class="cell-color-different"><?php /* 色の凡例 */ ?></div>
        <div>：実績変更によって、差異のある項目で前回入力値を表示</div>
    </div>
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
                            <div class="table-title flexbox-flex-start <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? 'using-simulator' : '' ?>">
                                <span>■日別予算を積み上げ</span>
                                <span class="using-label <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? '' : 'display-none' ?>">採用中</span>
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
                                    <div id="dateUsingFixed"
                                         class="using-button text-button meisai-button base-color">
                                        確定時に当予算を採用する
                                    </div>
                                    <div id="dataDeleteFixed"
                                         data-simulator-name="date" data-simulator-id="4"
                                         class="delete-button text-button meisai-button base-color">
                                        当シミュレートデータを削除
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="table-title flexbox-flex-start <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? 'using-simulator' : '' ?>">
                                <span>■日別予算を積み上げ</span>
                                <span class="using-label <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? '' : 'display-none' ?>">採用中</span>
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
                    <span><?= h(Tff220Define::formatNumber($oldRow['売上'])) ?></span>
                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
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
                    <span data-cell-name="yosanCustomerCountGrowRate"><?= h(Tff220Define::formatNumber($yosanRow['客数伸び率'], 1)) ?></span>%
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerCount"><?= h(Tff220Define::formatNumber($yosanRow['客数'])) ?></span>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanRotationRate"><?= h(Tff220Define::formatNumber($yosanRow['回転率'], 2)) ?></span>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerTankaSubtract"><?= h(Tff220Define::formatNumber($yosanRow['客単価加減値'])) ?></span>円
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanCustomerTanka"><?= h(Tff220Define::formatNumber($yosanRow['客単価'])) ?></span>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanYosanGrowRate"><?= h(Tff220Define::formatNumber($yosanRow['予算伸び率'], 1)) ?></span>%
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanUriageYosan"><?= h(Tff220Define::formatNumber($yosanRow['売上予算'])) ?></span>
                </td>
                <td class="table-cell-right">
                    <?php /* 月テーブルに構成比は無し */ ?>
                </td>
                <td class="table-cell-right">
                    <span id="datePersonalCostRateLabelFixed">
                        <?php if ($requestData['viewPersonalCostTable'] === '1'): ?>
                            <?= h(Tff220Define::formatNumber($yosanRow['人件費率'], 1) . '%') ?>
                        <?php endif; ?>
                    </span>
                </td>
            </tr>
            </tbody>
            <thead class="simulator-detail-table">
            <tr class="table-margin-row">
                <td colspan="18">
                    <div class="flexbox-space-between">
                        <div id="date_detailLabelFixed">
                            <?= h($monthYosanData['予算']['date']['日別割り振り区分'] === '2' ? '平日・週末別に割り振り' : '曜日別に割り振り'); ?>
                        </div>
                        <div class="detail-table-arrow-up"></div>
                    </div>
                </td>
            </tr>
            <tr>
                <td rowspan="2">日付</td>
                <td rowspan="2">曜日</td>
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
                        <div class="table-title flexbox-flex-start <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? 'using-simulator' : '' ?>">
                            <span>■日別予算を積み上げ</span>
                            <span class="using-label <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? '' : 'display-none' ?>">採用中</span>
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
                                <div id="dateUsing"
                                     class="using-button text-button meisai-button base-color">
                                    確定時に当予算を採用する
                                </div>
                                <div id="dateDelete"
                                     data-simulator-name="date" data-simulator-id="4"
                                     class="delete-button text-button meisai-button base-color">
                                    当シミュレートデータを削除
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="table-title flexbox-flex-start <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? 'using-simulator' : '' ?>">
                            <span>■日別予算を積み上げ</span>
                            <span class="using-label <?= Tff220Define::isUsingSimulator('date', $monthYosanData) ? '' : 'display-none' ?>">採用中</span>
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
                <span><?= h(Tff220Define::formatNumber($oldRow['売上'])) ?></span>
                <?= $this->AspitFood->hidden('oldUriage', ['value' => $oldRow['売上']]) ?>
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
                <span data-cell-name="yosanCustomerCountGrowRate"><?= h(Tff220Define::formatNumber($yosanRow['客数伸び率'], 1)) ?></span>%
                <?= $this->AspitFood->hidden("customerCountGrowRate",
                    ['id' => "date_customerCountGrowRate", 'value' => $yosanRow['客数伸び率']]); ?>
            </td>
            <td class="table-cell-right">
                <span data-cell-name="yosanCustomerCount"><?= h(Tff220Define::formatNumber($yosanRow['客数'])) ?></span>
                <?= $this->AspitFood->hidden("customerCount",
                    ['id' => "date_customerCount", 'value' => $yosanRow['客数']]); ?>
            </td>
            <td class="table-cell-right">
                <span data-cell-name="yosanRotationRate"><?= h(Tff220Define::formatNumber($yosanRow['回転率'], 2)) ?></span>
                <?= $this->AspitFood->hidden("rotationRate",
                    ['id' => "date_rotationRate", 'value' => $yosanRow['回転率']]); ?>
            </td>
            <td class="table-cell-right">
                <span data-cell-name="yosanCustomerTankaSubtract"><?= h(Tff220Define::formatNumber($yosanRow['客単価加減値'])) ?></span>円
                <?= $this->AspitFood->hidden("customerTankaSubtract",
                    ['id' => "date_customerTankaSubtract", 'value' => $yosanRow['客単価加減値']]); ?>
            </td>
            <td class="table-cell-right">
                <span data-cell-name="yosanCustomerTanka"><?= h(Tff220Define::formatNumber($yosanRow['客単価'])) ?></span>
                <?= $this->AspitFood->hidden("customerTanka",
                    ['id' => "date_customerTanka", 'value' => $yosanRow['客単価']]); ?>
            </td>
            <td class="table-cell-right">
                <span data-cell-name="yosanYosanGrowRate"><?= h(Tff220Define::formatNumber($yosanRow['予算伸び率'], 1)) ?></span>%
                <?= $this->AspitFood->hidden("yosanGrowRate",
                    ['id' => "date_yosanGrowRate", 'value' => $yosanRow['予算伸び率']]); ?>
            </td>
            <td class="table-cell-right">
                                <span id="dateUriageYosan"
                                      data-cell-name="yosanUriageYosan"><?= h(Tff220Define::formatNumber($yosanRow['売上予算'])) ?></span>
                <?= $this->AspitFood->hidden("uriageYosan",
                    ['id' => "date_uriageYosan", 'value' => $yosanRow['売上予算']]); ?>
            </td>
            <td class="table-cell-right">
                <?php /* 月テーブルに構成比は無し */ ?>
            </td>
            <td class="table-cell-right">
                <span id="datePersonalCostRateLabel">
                    <?php if ($requestData['viewPersonalCostTable'] === '1'): ?>
                        <?= h(Tff220Define::formatNumber($yosanRow['人件費率'], 1) . '%') ?>
                    <?php endif; ?>
                </span>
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
                        <?= h($monthYosanData['予算']['date']['日別割り振り区分'] === '2' ? '平日・週末別に割り振り' : '曜日別に割り振り'); ?>
                    </div>
                    <div class="detail-table-arrow-up"></div>
                </div>
            </td>
        </tr>
        <tr>
            <td rowspan="2">日付</td>
            <td rowspan="2">曜日</td>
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
                data-day-of-week="<?= h($row['曜日区分']) ?>" data-weekday-and-holiday="<?= h($row['平日週末区分']) ?>"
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
                    <span data-cell-name="oldUriage"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['売上'])) ?></span>
                    <?= $this->AspitFood->hidden('oldUriage', ['value' => $row['過去実績平均'][$divideKubun]['売上']]) ?>
                    <?= $this->AspitFood->hidden('oldUriageByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['売上']]) ?>
                    <?= $this->AspitFood->hidden('oldUriageByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['売上']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldYosan"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['予算'])) ?></span>
                    <?= $this->AspitFood->hidden('oldYosan', ['value' => $row['過去実績平均'][$divideKubun]['予算']]) ?>
                    <?= $this->AspitFood->hidden('oldYosanByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['予算']]) ?>
                    <?= $this->AspitFood->hidden('oldYosanByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['予算']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldCustomerCount"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['客数'])) ?></span>
                    <?= $this->AspitFood->hidden('oldCustomerCount', ['value' => $row['過去実績平均'][$divideKubun]['客数']]) ?>
                    <?= $this->AspitFood->hidden('oldCustomerCountByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['客数']]) ?>
                    <?= $this->AspitFood->hidden('oldCustomerCountByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['客数']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldSeatCount"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['席数'])) ?></span>
                    <?= $this->AspitFood->hidden('oldSeatCount', ['value' => $row['過去実績平均'][$divideKubun]['席数']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldRotationRate"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['回転率'], 2)) ?></span>
                    <?= $this->AspitFood->hidden('oldRotationRate', ['value' => $row['過去実績平均'][$divideKubun]['回転率']]) ?>
                    <?= $this->AspitFood->hidden('oldRotationRateByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['回転率']]) ?>
                    <?= $this->AspitFood->hidden('oldRotationRateByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['回転率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldCustomerTanka"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['客単価'])) ?></span>
                    <?= $this->AspitFood->hidden('oldCustomerTanka', ['value' => $row['過去実績平均'][$divideKubun]['客単価']]) ?>
                    <?= $this->AspitFood->hidden('oldCustomerTankaByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['客単価']]) ?>
                    <?= $this->AspitFood->hidden('oldCustomerTankaByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['客単価']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="oldCompleteRate"><?= h(Tff220Define::formatNumber($row['過去実績平均'][$divideKubun]['達成率'], 2)) ?></span>%
                    <?= $this->AspitFood->hidden('oldCompleteRate', ['value' => $row['過去実績平均'][$divideKubun]['達成率']]) ?>
                    <?= $this->AspitFood->hidden('oldCompleteRateByDayOfWeek', ['value' => $row['過去実績平均']['曜日別']['達成率']]) ?>
                    <?= $this->AspitFood->hidden('oldCompleteRateByWeekdayAndHoliday', ['value' => $row['過去実績平均']['平日週末別']['達成率']]) ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="labelCustomerCountGrowRate"><?= h(Tff220Define::formatNumber($row['予算']['客数伸び率'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('customerCountGrowRate',
                        ['id' => "date_customerCountGrowRate_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['客数伸び率'], 1))]); ?>
                    <?= $this->AspitFood->hidden('yosanCustomerCountGrowRate', ['value' => h(Tff220Define::formatNumber($row['予算']['客数伸び率'], 1))]); ?>
                </td>
                <td class="table-cell-right">
                    <?php if ($yosanShoninStatus !== '2'): ?>
                        <?= $this->AspitFood->text('yosanCustomerCount', 6,
                            ['class'          => 'validate-target numeric-6',
                             'value'          => h(Tff220Define::formatNumber($row['予算']['客数'])),
                             'data-date-flag' => '1',
                             'data-item-name' => '客数',
                             'data-int-digit' => '5',
                             'data-dec-digit' => '0',
                             'data-not-minus' => '1']); ?>
                    <?php else: ?>
                        <span data-cell-name="labelCustomerCount"><?= h(Tff220Define::formatNumber($row['予算']['客数'])) ?></span>
                        <?= $this->AspitFood->hidden('yosanCustomerCount', ['value' => h(Tff220Define::formatNumber($row['予算']['客数']))]); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('customerCount', ['id' => "date_customerCount_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['客数']))]); ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="labelRotationRate"><?= h(Tff220Define::formatNumber($row['予算']['回転率'], 2)) ?></span>
                    <?= $this->AspitFood->hidden('rotationRate',
                        ['id' => "date_rotationRate_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['回転率'], 2))]); ?>
                    <?= $this->AspitFood->hidden('yosanRotationRate', ['value' => h(Tff220Define::formatNumber($row['予算']['回転率'], 2))]); ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="labelCustomerTankaSubtract"><?= h(Tff220Define::formatNumber($row['予算']['客単価加減値'])) ?></span>円
                    <?= $this->AspitFood->hidden('customerTankaSubtract',
                        ['id' => "date_customerTankaSubtract_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['客単価加減値']))]); ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="labelCustomerTanka"><?= h(Tff220Define::formatNumber($row['予算']['客単価'])) ?></span>
                    <?= $this->AspitFood->hidden('customerTanka',
                        ['id' => "date_customerTanka_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['客単価']))]); ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="labelYosanGrowRate"><?= h(Tff220Define::formatNumber($row['予算']['予算伸び率'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('yosanGrowRate',
                        ['id' => "date_yosanGrowRate_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['予算伸び率'], 1))]); ?>
                    <?= $this->AspitFood->hidden('yosanYosanGrowRate', ['value' => h(Tff220Define::formatNumber($row['予算']['予算伸び率'], 1))]); ?>
                </td>
                <td class="table-cell-right">
                    <?php if ($yosanShoninStatus !== '2'): ?>
                        <?= $this->AspitFood->text('yosanUriageYosan', 11,
                            ['class'          => 'validate-target numeric-11',
                             'value'          => h(Tff220Define::formatNumber($row['予算']['売上予算'])),
                             'data-date-flag' => '1',
                             'data-item-name' => '売上予算',
                             'data-int-digit' => '9',
                             'data-dec-digit' => '0',
                             'data-not-minus' => '1']); ?>
                    <?php else: ?>
                        <span data-cell-name="labelUriageYosan"><?= h(Tff220Define::formatNumber($row['予算']['売上予算'])) ?></span>
                        <?= $this->AspitFood->hidden('yosanUriageYosan', ['value' => h(Tff220Define::formatNumber($row['予算']['売上予算']))]); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('uriageYosan', ['id' => "date_uriageYosan_$index", 'value' => h(Tff220Define::formatNumber($row['予算']['売上予算']))]); ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanRatio"><?= h(Tff220Define::formatNumber($row['予算']['構成比'], 1)) ?></span>%
                    <?= $this->AspitFood->hidden('ratio',
                        ['id' => "date_ratio_$index", 'value' => $row['予算']['構成比']]); ?>
                </td>
                <td class="table-cell-right">
                    <span data-cell-name="yosanPersonalCostRate">
                        <?php if ($requestData['viewPersonalCostTable'] === '1'): ?>
                            <?= h(Tff220Define::formatNumber($row['予算']['人件費率'], 1) . '%') ?>
                        <?php endif; ?>
                    </span>
                    <?= $this->AspitFood->hidden("personalCostRate",
                        ['id' => "date_personalCostRate_$index", 'value' => $row['予算']['人件費率']]); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>