<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf880Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(臨時)」のカレンダー画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $calenderData
 * @var array         $requestData
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

//TODO 1:明細、2:一括設定レイヤ　定数にする？
$isLayer = $requestData['loadTypeFrom'] === Tmf880Define::LOAD_TYPE_LAYER ? 1 : 0;

//TODO ダミー daoに記載？
$tmpDate = date_create_immutable($requestData['targetDateFrom']);
$calenderData = [];
for ($i = 0; $i < 42; $i++) {
    // 日付をフォーマットして配列に追加
    $data['年月日'] = $tmpDate->format(DateTimeUtility::DATE);
    if ($i === 0 || $tmpDate->format('j') === '1') {
        $data['年月日表示'] = $tmpDate->format('n/j');
    } else {
        $data['年月日表示'] = $tmpDate->format('j');
    }
    $data['祝祭日真偽'] = 0;
    $data['配送設定有無'] = rand(0, 1);
    $data['締時間設定有無'] = rand(0, 1);
    $data['休日設定有無'] = rand(0, 1);
    $calenderData[] = $data;
    // 次の日に進める
    $tmpDate = $tmpDate->modify('+1 day');
}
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
                <?= $this->AspitFood->checkbox("checkHeader_$i", ['data-weekday' => $i]); ?>
            </div>
        <?php endfor; ?>
        <?php foreach ($calenderData as $key => $row): ?>
            <?php
            //TODO ↓ダミー daoに記載？
            if ($row['祝祭日真偽']) {
                $class = 'sunday';
            } else {
                switch (DateTimeUtility::getWeekdayNumber(date_create_immutable($row['年月日']))) {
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
                <div class="date-check">
                    <span><?= h($row['年月日表示']) ?></span>
                    <?= $this->AspitFood->checkbox('checkCell_' . date_create_immutable($row['年月日'])->format('Ymd'),
                        ['data-date' => $row['年月日']]); ?>
                </div>
                <?php if ($row['配送設定有無']): ?>
                    <div class="exist-haisou"><?= h(!$isLayer ? '配送設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <?php if ($row['締時間設定有無']): ?>
                    <div class="exist-shime-time"><?= h(!$isLayer ? '締時間設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <?php if ($row['休日設定有無']): ?>
                    <div class="exist-holiday"><?= h(!$isLayer ? '休日設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <input type="hidden" class="modified-target-date" value="<?= h($requestData['modifiedTargetDate']) ?>"/>
<?php endif; ?>
<input type="hidden" class="result-code" value="<?= h($resultCode) ?>"/>
