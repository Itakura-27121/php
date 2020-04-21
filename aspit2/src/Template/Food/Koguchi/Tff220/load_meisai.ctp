<?php
//インポート
use App\Controller\Food\Koguchi\Item\Tff220Define;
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
 * @var string        $isDifferentHasuShoriCriteria
 * @var bool          $isConfirmed
 * @var string        $confirmedInformation
 * @var bool          $isUseInputYosan
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
?>

<?php if ($monthYosanData): ?>
    <?= $this->AspitFood->hidden('monthYosanDirectInput_exists', ['id' => 'monthYosanDirectInput_exists', 'value' => $existsMonthYosanDirectInputData]); ?>
    <?= $this->AspitFood->hidden('dayOfWeek_exists', ['id' => 'dayOfWeek_exists', 'value' => $existsDayOfWeekData]); ?>
    <?= $this->AspitFood->hidden('weekdayAndHoliday_exists', ['id' => 'weekdayAndHoliday_exists', 'value' => $existsWeekdayAndHolidayData]); ?>
    <?= $this->AspitFood->hidden('date_exists', ['id' => 'date_exists', 'value' => $existsDateData]); ?>

    <div id="detailArea_loadMeisai_head" class="flexbox-space-between">
        <div class="font-important">
            <?= lfToBr($confirmedInformation) ?>
        </div>
        <div>
            <div id="buttonOpenWindowTar200" class="text-button meisai-command-button">予算実績表(曜日別)</div>
            <div id="buttonOpenWindowTar210" class="text-button meisai-command-button">予算実績表(月別)</div>
            <div id="buttonOpenWindowTar150" class="text-button meisai-command-button">客層別売上</div>
        </div>
    </div>

    <div class="flexbox-flex-start">
        <div id="detailArea_loadMeisai_body">
            <?php
            /* ■ 月予算 ■ */
            if ($monthYosanDirectInputData) {
                include 'load_meisai_1_monthYosanDirectInput.ctp';
            }
            /* ■ 曜日別 ■ */
            if ($dayOfWeekData) {
                include 'load_meisai_2_dayOfWeek.ctp';
            }
            /* ■ 平日・週末別予算を積み上げ ■ */
            if ($weekdayAndHolidayData) {
                include 'load_meisai_3_weekdayAndHoliday.ctp';
            }
            /* ■ 日別予算を積み上げ ■ */
            if ($dateData) {
                include 'load_meisai_4_date.ctp';
            }
            ?>
            <div id="remarksTextareaContainer">
                <div>備考欄（500文字以内）</div>
                <?php if ($yosanShoninStatus !== '2'): ?>
                    <?= $this->AspitFood->textarea("simulatorRemarks", 12,
                        ['id' => 'simulatorRemarks', 'value' => $monthYosanData['過去実績平均']['備考']]) ?>
                <?php else: ?>
                    <?= lfToBr($monthYosanData['過去実績平均']['備考']) ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        /* ■ 人件費概算入力表 ■ */
        if ($personalCostData) {
            include 'load_meisai_5_personalCost.ctp';
        }
        ?>
    </div>

    <?= $this->AspitFood->hidden('isDifferentHasuShoriCriteria', ['id' => 'isDifferentHasuShoriCriteria', 'value' => $isDifferentHasuShoriCriteria]) ?>
    <?= $this->AspitFood->hidden('isUseInputYosan', ['id' => 'isUseInputYosan', 'value' => $isUseInputYosan ? '1' : '0']) ?>
    <?= $this->AspitFood->hidden('isConfirmed', ['id' => 'isConfirmed', 'value' => $isConfirmed ? '1' : '0']) ?>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <?php /* 渡す必要のある入力値はhidden値にセットされるので、入力値以外に必要なもののみ渡すこと。 */ ?>
    <?= $this->AspitFood->hidden('kigyoCode', ['id' => 'kigyoCode', 'value' => (int)substr($requestData['tenpoPkey'], 0, 8)]) ?>
    <?= $this->AspitFood->hidden('tenpoCode', ['id' => 'tenpoCode', 'value' => (int)substr($requestData['tenpoPkey'], 8, 4)]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateYM', ['id' => 'yosanCalculateYM', 'value' => $requestData['yosanCalculateYM']]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateFromYMD', ['id' => 'yosanCalculateFromYMD', 'value' => $requestData['yosanCalculateFromYMD']]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateToYMD', ['id' => 'yosanCalculateToYMD', 'value' => $requestData['yosanCalculateToYMD']]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateNendo', ['id' => 'yosanCalculateNendo', 'value' => $requestData['yosanCalculateNendo']]) ?>
    <?= $this->AspitFood->hidden('yosanShoninStatus', ['id' => 'yosanShoninStatus', 'value' => $yosanShoninStatus]) ?>
    <?= $this->AspitFood->hidden('usingSimulatorName', ['id' => 'usingSimulatorName', 'value' => Tff220Define::getUsingSimulatorName($monthYosanData)]) ?>
    <?= $this->AspitFood->hidden('yosanCalculateDateCount', ['id' => 'yosanCalculateDateCount', 'value' => $calculateDateCount]) ?>
    <?= $this->AspitFood->hidden('targetDateCount', ['id' => 'targetDateCount', 'value' => $requestData['targetDateCount']]) ?>
    <?= $this->AspitFood->hidden('requestFromTff160', ['id' => 'requestFromTff160', 'value' => $requestData['requestFromTff160']]) ?>
    <?php /* ↓検索実行時点の条件↓ */ ?>
    <?= $this->AspitFood->hidden('targetGetsudoFrom', ['value' => $requestData['targetGetsudoFrom']]) ?>
    <?= $this->AspitFood->hidden('outputMonthYosanDirectInput', ['value' => $requestData['outputMonthYosanDirectInput']]) ?>
    <?= $this->AspitFood->hidden('outputByDayOfWeek', ['value' => $requestData['outputByDayOfWeek']]) ?>
    <?= $this->AspitFood->hidden('outputByWeekdayAndHoliday', ['value' => $requestData['outputByWeekdayAndHoliday']]) ?>
    <?= $this->AspitFood->hidden('outputByDate', ['value' => $requestData['outputByDate']]) ?>
    <?= $this->AspitFood->hidden('outputByDayOfWeek', ['value' => $requestData['outputByDayOfWeek']]) ?>
    <?= $this->AspitFood->hidden('targetGetsudoRange', ['id' => 'targetGetsudoRange', 'value' => $requestData['targetGetsudoRange']]) ?>
    <?= $this->AspitFood->hidden('viewPersonalCostTable', ['id' => 'viewPersonalCostTable', 'value' => $requestData['viewPersonalCostTable']]) ?>
    <?= $this->AspitFood->hidden('personalCostInputType', ['id' => 'personalCostInputType', 'value' => $requestData['personalCostInputType']]) ?>
    <?= $this->AspitFood->hidden('hasuShoriDigitKubun', ['id' => 'hasuShoriDigitKubun', 'value' => $requestData['hasuShoriDigitKubun']]) ?>
    <?= $this->AspitFood->hidden('hasuShoriMethodKubun', ['id' => 'hasuShoriMethodKubun', 'value' => $requestData['hasuShoriMethodKubun']]) ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>