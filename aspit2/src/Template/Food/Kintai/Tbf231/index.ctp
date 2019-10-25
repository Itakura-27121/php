<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 */
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
* ・文字コード指定：UTF-8
* ・キャッシュ無効
* ・電話番号検出無効
* ・ブラウザタイトル設定
* ・CSS設定
*   ・全画面共通CSS
*   ・業務画面共通CSS
*   ・業務カテゴリCSS
*   ・画面固有CSS
*/
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title>勤務一覧</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css($aspit_food_css) . PHP_EOL ?>
    <?= $this->Html->css($program_css) . PHP_EOL ?>
</head>
<body>
<?php /*◆◆◆ メイン領域の外枠開始 ◆◆◆*/ ?>
<div id="mainAreaContainer">
    <div id="headerContainer" class="flexbox-space-between">
        <div id="title">
            <?php if($onLoadViewShift === '0') { ?>
            勤務一覧
            <?php } else { ?>
            シフト表
            <?php } ?>
        </div>
        <ul id="commandAreaRight" class="flexbox-flex-end">
            <li id="closeButton" class="text-button command-button">閉じる</li>
        </ul>
    </div>

    <?php /*ボタンエリア*/ ?>
    <?php /*TODO 2次対応のため一旦非表示*/ ?>
    <!--
    <div id="buttonAreaContainer">
        <div class="text-button" id="displaySwitchButton">
            <p id="displaySwitchButtonLabel" class="arrow triangle-in-ring">
            <?php if($onLoadViewShift === '0') { ?>
            シフト表
            <?php } else { ?>
            勤務一覧
            <?php } ?>
            </p>
        </div>
        <div class="text-button <?php if($onLoadViewShift === '0' || $canChangeTimeAfter === false) { ?> display-none <?php } ?>" id="addOneButton">
            <p id="addOneButtonLabel" class="arrow triangle-in-ring">1時間進む</p>
        </div>
        <div class="text-button <?php if($onLoadViewShift === '0' || $canChangeTimeBefore === false) { ?> display-none <?php } ?>" id="minusOneButton">
            <p id="minusOneButtonLabel" class="arrow triangle-in-ring">1時間戻る</p>
        </div>
    </div>
    -->

    <div class="clear-both"></div>

    <?php /*勤務中一覧*/ ?>
    <div id="workingListContainer">
        <?php if($resultCode === "0") { ?>
            <?php if(count($workingList) > 0) { ?>
            <div class="working-list-contents <?php if($onLoadViewShift === '1') { ?> display-none <?php } ?>" id="workingListTable">
                <table>
                    <thead>
                    <tr>
                        <td class="code">コード</td>
                        <td>氏名</td>
                        <td>区分</td>
                        <td>状況</td>
                        <td>部署</td>
                        <td>出勤</td>
                        <td>退勤</td>
                        <?php if($request["hidWorkingReportKubun"] === '2') { ?>
                        <td>勤怠一覧</td>
                        <?php } ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($workingList as $workingData) { ?>
                    <?php // 一覧表出力用の店舗CD設定 ?>
                    <?php $kigyoTenpoCode = str_pad($workingData['所属企業CD'],8,"0",STR_PAD_LEFT).$workingData['所属店舗CD'] ?>
                    <tr class="
                        <?php if($workingData["エラー"] === '1'){ ?>
                        working-list-error-row
                        <?php } elseif($workingData["表示順"] === '3'){ ?>
                        working-list-out-row
                        <?php } ?>
                    ">
                        <td><?= h($workingData["表示用社員CD"])?></td>
                        <td>
                            <?= h($workingData["氏名"])?>
                            <?php if($workingData["応援区分"] === '1'){ ?>
                            (<span class="ouen-red">応援</span>)
                            <?php } ?>
                        </td>
                        <td><?= h($workingData["社員区分"])?></td>
                        <td><?= h($workingData["ステータス"])?></td>
                        <td><?= h($workingData["部署名称"])?></td>
                        <td>
                            <?php // TODO 申請時刻 ?>
                            <?= h($workingData["入店時間"])?>
                            <br>
                            <?php if($workingData["打刻入店時間"] !== '') { ?>
                            (<?= h($workingData["打刻入店時間"])?>)
                            <?php } ?>
                        </td>
                        <td>
                            <?php // TODO 申請時刻 ?>
                            <?= h($workingData["退店時間"])?>
                            <br>
                            <?php if($workingData["打刻退店時間"] !== '') { ?>
                            (<?= h($workingData["打刻退店時間"])?>)
                            <?php } ?>
                        </td>
                        <?php if($request["hidWorkingReportKubun"] === '2') { ?>
                        <td>
                            <div class="working-list-button text-button" data-employee="<?=h($workingData['表示用社員CD'])?>" data-tenpo="<?=h($kigyoTenpoCode)?>" data-month="<?=h($workingData['前月度'])?>">先月</div>
                            <div class="working-list-button text-button" data-employee="<?=h($workingData['表示用社員CD'])?>" data-tenpo="<?=h($kigyoTenpoCode)?>" data-month="<?=h($workingData['今月度'])?>">今月</div>
                        </td>
                        <?php } ?>
                    </tr>
                    <?php } ?>
                    <?= $this->Form->create(NULL, ['id' => 'formWorkReport', 'type' => 'post', 'url' => $this->Url->build(['action' =>'', '_base' => false])]); ?>
                    <input type="hidden" name="executeKubun" value="5">
                    <input type="hidden" name="searchCondition" value="1">
                    <input type="hidden" name="todayMonthDateFrom" value="<?=h($request['todayMonthStartDate'])?>">
                    <input type="hidden" name="todayMonthDateTo" value="<?=h($request['todayMonthEndDate'])?>">
                    <input type="hidden" name="beforeMonthDateFrom" value="<?=h($request['beforeMonthStartDate'])?>">
                    <input type="hidden" name="beforeMonthDateTo" value="<?=h($request['beforeMonthEndDate'])?>">
                    <input type="hidden" name="targetDateFrom" value="">
                    <input type="hidden" name="targetDateFrom_Y" value="">
                    <input type="hidden" name="targetDateFrom_M" value="">
                    <input type="hidden" name="targetDateFrom_D" value="">
                    <input type="hidden" name="targetDateTo" value="">
                    <input type="hidden" name="targetDateTo_Y" value="">
                    <input type="hidden" name="targetDateTo_M" value="">
                    <input type="hidden" name="targetDateTo_D" value="">
                    <input type="hidden" name="targetYm_Y" value="">
                    <input type="hidden" name="targetYm_M" value="">
                    <input type="hidden" name="targetYm" value="">
                    <input type="hidden" name="employeeKubun" value="2">
                    <input type="hidden" name="displayAffiliation" value="1">
                    <input type="hidden" name="dakokuDifferenceDisplay" value="0">
                    <input type="hidden" name="meisaiDakokuDisplay" value="0">
                    <input type="hidden" name="dakokuDateDisplay" value="0">
                    <input type="hidden" name="zeroDisplay" value="1">
                    <input type="hidden" name="kanriKubunCondition" value="0">
                    <input type="hidden" name="kanriKubun1" value="0">
                    <input type="hidden" name="kanriKubun2" value="0">
                    <input type="hidden" name="kanriKubun3" value="0">
                    <input type="hidden" name="fcmode" value="<?=h($fcmode)?>">
                    <input type="hidden" name="tenpoPkey[]" id="hidSendTenpoCode" value="<?=h(str_pad($request['hidKigyoCode'],8,"0",STR_PAD_LEFT) . $request['hidTenpoCode'])?>">
                    <input type="hidden" name="bushoPkey[]" value="0">
                    <input type="hidden" name="kanriKubun[]" value="0">
                    <input type="hidden" name="programId" value="tbr020">
                    <input type="hidden" name="hidSelectedTenpoName" value="全ての店舗">
                    <input type="hidden" name="hidSelectedBushoName" value="全ての部署">
                    <input type="hidden" name="hidSelectedKanriKubunName" value="全ての管理区分">
                    <input type="hidden" name="kigyoCode" value="<?=h($request['hidKigyoCode'])?>">
                    <input type="hidden" name="employeeCode" id="hidSendEmployeeCode" value="">
                    <input type="hidden" id="hidMonth" name="hidMonth" value="0">
                    <?= $this->Form->end(); ?>
                    </tbody>
                </table>
            </div>

            <div class="working-list-contents <?php if($onLoadViewShift === '0') { ?> display-none <?php } ?>" id="workingListGraph">
                <table>
                    <thead>
                    <tr>
                        <td class="code">コード</td>
                        <td>氏名</td>
                        <td>区分</td>
                        <td>状況</td>
                        <td>部署</td>
                        <?php foreach($timeLine as $key => $time){ ?>
                            <td colspan="4" class="table-grid" id="graphTimeHead_<?=h($key)?>"><?=h(str_pad((string)$time,2,"0",STR_PAD_LEFT))?></td>
                        <?php } ?>
                    </tr>
                    </thead>
                    <tbody>
                        <?php foreach($workingList as $workingData) { ?>
                            <tr class="
                                <?php if($workingData["エラー"] === '1'){ ?>
                                working-list-error-row
                                <?php } elseif($workingData["表示順"] === '3'){ ?>
                                working-list-out-row
                                <?php } ?>
                            ">
                                <td rowspan="2"><?= h($workingData["表示用社員CD"])?></td>
                                <td rowspan="2">
                                    <?= h($workingData["氏名"])?>
                                    <?php if($workingData["応援区分"] === '1'){ ?>
                                    (<span class="ouen-red">応援</span>)
                                    <?php } ?>
                                </td>
                                <td rowspan="2"><?= h($workingData["社員区分"])?></td>
                                <td rowspan="2"><?= h($workingData["ステータス"])?></td>
                                <td rowspan="2"><?= h($workingData["部署名称"])?></td>

                                <?php foreach($timeLine as $key => $time){ ?>
                                    <?php foreach($minutesLine as $minutes){ ?>
                                        <?php $tmpClassName = ""; ?>
                                        <?php foreach($shiftList as $shiftData){ ?>
                                            <?php if($shiftData["社員CD"] !== $workingData["社員CD"]) continue; ?>
                                            <?php if($shiftData["年月日"] !== $workingData["年月日"]) continue; ?>
                                            <?php if($shiftData["出勤時間"] !== ""){ ?>
                                                <?php if($shiftData["退勤時間"] === ""){ ?>
                                                    <?php if($shiftData["出勤時間"] <= $nowHour . ":" . $nowMinutes){ ?>
                                                        <?php if($shiftData["出勤時間"] <= $time . ":" . $minutes && $time . ":" . $minutes < $nowHour . ":" . $nowMinutes){ ?>
                                                            <?php $tmpClassName = "color-plan-work"; ?>
                                                        <?php } ?>
                                                    <?php } else { ?>
                                                        <?php if($shiftData["出勤時間"] <= ($time + 24) . ":" . $minutes && ($time + 24) . ":" . $minutes < ($nowHour + 24) . ":" . $nowMinutes){ ?>
                                                           <?php $tmpClassName = "color-plan-work"; ?>
                                                        <?php } ?>
                                                    <?php } ?>
                                                <?php } else { ?>
                                                    <?php if($shiftData["出勤時間"] > $shiftData["退勤時間"]){ ?>
                                                        <?php $endHour = substr($shiftData["退勤時間"], 0, 2) + 24; ?>
                                                    <?php } else { ?>
                                                        <?php $endHour = substr($shiftData["退勤時間"], 0, 2); ?>
                                                    <?php } ?>
                                                    <?php $endMinutes = substr($shiftData["退勤時間"], 3, 2); ?>
                                                    <?php if($shiftData["出勤時間"] <= $time . ":" . $minutes && $time . ":" . $minutes < $endHour . ":" . $endMinutes){ ?>
                                                           <?php $tmpClassName = "color-plan-work"; ?>
                                                    <?php } ?>
                                                <?php } ?>
                                            <?php } ?>
                                        <?php } ?>
                                        <td
                                            class="time-graph table-top-dot <?=h($tmpClassName)?>"
                                            id="graphTimePlan_<?=h($key)?>_<?=h($minutes)?>"
                                        >
                                        </td>
                                    <?php } ?>
                                <?php } ?>
                            </tr>
                            <tr class="<?php if($workingData["エラー"] === '1'){ ?>working-list-error-row<?php } ?>">
                                <?php foreach($timeLine as $key => $time){ ?>
                                    <?php foreach($minutesLine as $minutes){ ?>
                                        <td
                                            class="time-graph table-bottom-dot
                                                <?php if($workingData["入店時間"] !== "" && $workingData["打刻区分"] !== "1"){ ?>
                                                    <?php if($workingData["退店時間"] === ""){ ?>
                                                        <?php if($workingData["入店時間"] <= $nowHour . ":" . $nowMinutes){ ?>
                                                            <?php if($workingData["入店時間"] <= $time . ":" . $minutes && $time . ":" . $minutes <= $nowHour . ":" . $nowMinutes){ ?>
                                                                color-real-work
                                                            <?php } ?>
                                                        <?php } else { ?>
                                                            <?php if($workingData["入店時間"] <= ($time + 24) . ":" . $minutes && ($time + 24) . ":" . $minutes <= ($nowHour + 24) . ":" . $nowMinutes){ ?>
                                                                color-real-work
                                                            <?php } ?>
                                                        <?php } ?>
                                                    <?php } else { ?>
                                                        <?php if($workingData["入店時間"] > $workingData["退店時間"]){ ?>
                                                            <?php $endHour = substr($workingData["退店時間"], 0, 2) + 24; ?>
                                                        <?php } else { ?>
                                                            <?php $endHour = substr($workingData["退店時間"], 0, 2); ?>
                                                        <?php } ?>
                                                        <?php $endMinutes = substr($workingData["退店時間"], 3, 2); ?>
                                                        <?php if($workingData["入店時間"] <= $time . ":" . $minutes && $time . ":" . $minutes <= $endHour . ":" . $endMinutes){ ?>
                                                            color-real-work
                                                        <?php } ?>
                                                    <?php } ?>
                                                <?php } ?>
                                                "
                                            id="graphTimeReal_<?=h($key)?>_<?=h($minutes)?>"
                                        >
                                        </td>
                                    <?php } ?>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <p>表示内容</p>
                <p>  上段：シフト設定時間  下段：実績時間</p>
            </div>

            <p>背景色</p>
            <p>  <span class="error-red">赤</span>：エラー  <span class="other-gray">グレー</span>：退勤済み、他店勤務中</p>

            <?php } else {?>
            勤務中の従業員が存在しません
            <?php } ?>
        <?php } else {?>
            <div id="messageContainer">
                <div class="flexbox-center">
                    <span id="messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
<?= $this->Form->create(NULL, ['id' => 'formTbf231', 'type' => 'post', 'target' => 'workingListWindow']); ?>
<?php /*企業CD*/ ?>
<input type="hidden" id="hidKigyoCode" name="hidKigyoCode" value="<?= h($request['hidKigyoCode']) ?>">
<?php /*店舗CD*/ ?>
<input type="hidden" id="hidTenpoCode" name="hidTenpoCode" value="<?= h($request['hidTenpoCode']) ?>">
<?php /*当日日付*/ ?>
<input type="hidden" id="hidToday" name="hidToday" value="<?= h($request['hidToday']) ?>">
<?php /*勤怠一覧出力区分*/ ?>
<input type="hidden" id="hidWorkingReportKubun" name="hidWorkingReportKubun" value="<?= h($request['hidWorkingReportKubun']) ?>">
<?php /*表示開始時間*/ ?>
<input type="hidden" id="hidGraphFirstHour" name="hidGraphFirstHour" value="<?= h($graphFirstHour) ?>">
<?php /*変動時間*/ ?>
<input type="hidden" id="hidAddHour" name="hidAddHour" value="">
<?php /*進む押下カウント*/ ?>
<input type="hidden" id="hidNextCount" name="hidNextCount" value="<?= h($nextCount) ?>">
<?php /*戻る押下カウント*/ ?>
<input type="hidden" id="hidPrevCount" name="hidPrevCount" value="<?= h($prevCount) ?>">
<?php /*画面読み込み時にシフト表を表示するか*/ ?>
<input type="hidden" id="hidOnLoadViewShift" name="hidOnLoadViewShift" value="">

<?= $this->Form->end(); ?>
<?php /*◆◆◆ メイン領域の外枠終了 ◆◆◆*/ ?>
<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/decimal-7.1.1.min.js') . PHP_EOL; ?>
<?= $this->Html->script(get_holidays_aspit_js_lib()) . PHP_EOL; ?>

<?php /*◆業務画面共通JS◆*/ ?>
<?= $this->Html->script($aspit_food_js) . PHP_EOL; ?>
<?= $this->Html->script($message_js) . PHP_EOL; ?>
<?= $this->Html->script($program_js) . PHP_EOL; ?>
<?php /*◆<script>タグの作成処理（PHP混在部での変数設定）◆*/ ?>
<?= $this->AspitFood->makeScript($jsParameters); ?>

</body>
</html>
