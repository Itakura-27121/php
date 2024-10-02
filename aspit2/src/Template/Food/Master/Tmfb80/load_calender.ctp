<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf880Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(臨時)」のカレンダー画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *  ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $calenderData
 * @var array         $requestData
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

/**
 * 曜日クラスを返却する
 * @param string $weekday 曜日(1:日～7:土)
 * @return string クラス名
 */
$getWeekdayClass = function (string $weekday) {
    switch ($weekday) {
        case '1': //日曜日
            return 'sunday';
        case '7': //土曜日
            return 'saturday';
        default:  //月～金曜日
            return 'normal';
    }
};
//レイヤ表示判定
$isLayer = $requestData['loadTypeFrom'] === Tmf880Define::LOAD_TYPE_LAYER ? 1 : 0;
//システム日付(yyyy/MM/dd)
$today = date_create_immutable('today')->format(DateTimeUtility::DATE);

//TODO ダミー
$today = date_create_immutable('last sunday');
$calendarData = [];
for ($i = 0; $i < 35; $i++) {
    // 日付をフォーマットして配列に追加
    $data['date'] = $today->format(DateTimeUtility::DATE);
    $data['isExistHaisou'] = rand(0, 1);
    $data['isExistShimeTime'] = rand(0, 1);
    $data['isExistHoliday'] = rand(0, 1);
    $calendarData[] = $data;
    // 次の日に進める
    $today = $today->modify('+1 day');
}
$isLayer = false;
//TODO ↑ダミー
?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div class="calender-grid-layout">
        <div class="calender-header sunday">日</div>
        <div class="calender-header normal">月</div>
        <div class="calender-header normal">火</div>
        <div class="calender-header normal">水</div>
        <div class="calender-header normal">木</div>
        <div class="calender-header normal">金</div>
        <div class="calender-header saturday">土</div>
        <?php foreach ($calendarData as $key => $row): ?>
            <?php
            //TODO ↓ダミー
            $dateTime = date_create_immutable($row['date']);
            if ($key === 0 || $dateTime->format('j') === '1') {
                $dateLabel = $dateTime->format('n/j');
            } else {
                $dateLabel = $dateTime->format('j');
            }
            if ($row['date'] === '2024/09/16' || $row['date'] === '2024/09/23') {
                $class = 'sunday';
            } else {
                switch (DateTimeUtility::getWeekdayNumber($dateTime)) {
                    case '1':  //日曜日
                        $class = 'sunday';
                        break;
                    case '7':  //土曜日
                        $class = 'saturday';
                        break;
                    default: //月～金曜日
                        $class = 'normal';
                        break;
                }
            }
            //TODO ↑ダミー
            ?>
            <div class="calender-cell <?= h($class) ?>">
                <div class="flexbox-space-between">
                    <span class="date-label"><?= h($dateLabel) ?></span>
                    <label>
                        <?= $this->AspitFood->checkbox('checkCalender', ['checked' => $row['checked']]); ?>
                    </label>
                </div>
                <?php if ($row['isExistHaisou']): ?>
                    <div class="exist-haisou"><?= h(!$isLayer ? '配送設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <?php if ($row['isExistShimeTime']): ?>
                    <div class="exist-shime-time"><?= h(!$isLayer ? '締時間設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <?php if ($row['isExistHoliday']): ?>
                    <div class="exist-holiday"><?= h(!$isLayer ? '休日設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<input type="hidden" class="result-code" value="<?= h($resultCode) ?>"/>

