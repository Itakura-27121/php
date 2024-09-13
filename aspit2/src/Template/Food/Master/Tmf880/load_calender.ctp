<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(臨時)」のカレンダー画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

//TODO ダミー daoに記載？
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
//TODO ↑ダミー daoに記載？
?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div class="calender-grid-layout">
        <?php for ($i = 1; $i <= 7; $i++): ?>
            <?php switch ($i) {
                case 1:
                    $class = 'sunday';
                    break;
                case 7:
                    $class = 'saturday';
                    break;
                default:
                    $class = 'normal';
                    break;
            }
            ?>
            <div class="calender-header <?= h($class) ?>"><?= h(DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i)) ?>
                <?= $this->AspitFood->checkbox("checkWeekday$i", ['id' => '']); ?>
            </div>
        <?php endfor; ?>
        <?php foreach ($calendarData as $key => $row): ?>
            <?php
            //TODO ↓ダミー daoに記載？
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
            //TODO ↑ダミー daoに記載？
            ?>
            <div class="calender-cell <?= h($class) ?>">
                <div>
                    <div class="date-label"><?= h($dateLabel) ?></div>
                    <?= $this->AspitFood->checkbox('checkCalender_' . date_create_immutable($row['date'])->format('yyyyMMdd')); ?>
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
<?php /* TODO 呼び出し元：loadType（1:明細、2:一括設定レイヤ）  */ ?>
<input type="hidden" id="resultCode_loadCalender_<?= h($requestData['loadType']) ?>" value="<?= h($resultCode) ?>"/>
