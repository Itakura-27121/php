<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmfb80Define;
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
//システム日付(yyyy/MM/dd)
$today = date_create_immutable('today')->format(DateTimeUtility::DATE);
//レイヤ表示判定
$isLoadMeisai = $requestData['loadTypeFrom'] === Tmfb80Define::LOAD_TYPE_MEISAI ? 1 : 0;

?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div class="calender-grid-layout">
        <?php for ($i = 1; $i <= 7; $i++): ?>
            <div class="calender-header <?= h($getWeekdayClass($i)) ?>"><?= h(DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i)) ?>
                <?= $this->AspitFood->checkbox('checkHeader[]', ['value' => $i]); ?>
            </div>
        <?php endfor; ?>
        <?php foreach ($calenderData as $key => $row): ?>
            <div class="calender-cell <?= h($getWeekdayClass($row['曜日'])) ?>">
                <div class="date-check">
                    <span><?= h($row['年月日表示']) ?></span>
                    <?php if ($row['年月日'] >= $today): ?>
                        <?= $this->AspitFood->checkbox('checkCell[]', [
                            'value'   => $row['年月日'],
                            'checked' => in_array($row['年月日'], $requestData['meisaiCell']),
                        ]); ?>
                    <?php endif; ?>
                </div>
                <?php if ($row['配送設定有無']): ?>
                    <div class="exist-haisou"><?= h($isLoadMeisai ? '配送設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <?php if ($row['締時間設定有無']): ?>
                    <div class="exist-shime-time"><?= h($isLoadMeisai ? '締時間設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <?php if ($row['休日設定有無']): ?>
                    <div class="exist-holiday"><?= h($isLoadMeisai ? '休日設定あり' : '') ?></div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <input type="hidden" class="modified-target-date" value="<?= h($requestData['modifiedTargetDate']) ?>"/>
<?php endif; ?>
<input type="hidden" class="result-code" value="<?= h($resultCode) ?>"/>

