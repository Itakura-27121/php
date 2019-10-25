<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $fixedTimeSetting
 * @var array         $fixedTimeFixedDayCount
 * @var array         $getsudo
 * @var array         $selectBox
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

<div id="contentArea_loadLayerTankaTimeNameSetting">
    <div id="settingTarget_loadLayerTankaTimeNameSetting">
        <table class="border-table settingTargetName">
            <tr>
                <td class="base-color">
                    <span><?= h($fixedTimeSetting['設定対象名称']) ?></span>
                </td>
            </tr>
        </table>
    </div>
    <br>
    <div id="detailArea_loadFixedTimeFixedDayCountSetting">

        <table id="detailTable_fixedTimeSetting_loadFixedTimeFixedDayCountSetting" class="criteria-table">
            <tr>
                <td class="criteria-cell-label width-280px" rowspan="3">
                    半日/労働時間
                </td>
                <td class="criteria-cell-label" colspan="2">
                    社員
                </td>
                <td>
                    <?= $this->AspitFood->text('halfDayWorkFixedTime', 1, ['class' => 'numeric-2', 'value' => h($fixedTimeSetting['半日所定時間'])]); ?>
                    時間
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    PA
                </td>
                <td class="criteria-cell-label">
                    半日設定
                </td>
                <td>
                    <?= $this->AspitFood->radio('halfDayFixedTimePAFlag', ['1' => '設定する', '2' => '設定しない'], ['val' => $fixedTimeSetting['半日所定時間PAﾌﾗｸﾞ']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    時間
                </td>
                <td>
                    <?= $this->AspitFood->radio('halfDayFixedTimePAKubun', ['1' => '１日の所定時間の半分', '2' => ''], ['val' => $fixedTimeSetting['半日所定時間PA区分']]); ?>

                    <?= $this->AspitFood->text('halfDayWorkFixedTimePA', 1, ['class' => 'numeric-2', 'value' => h($fixedTimeSetting['半日所定時間PA'] !== '0' ? $fixedTimeSetting['半日所定時間PA'] : '')]); ?>
                    時間
                </td>
            </tr>

            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    日/労働時間
                </td>
                <td class="criteria-cell-label" colspan="2">
                    社員
                </td>
                <td>
                    <?= $this->AspitFood->select('fullDayWorkFixedTimeShainHour', $selectBox['hour'], ['val' => str_pad(explode('.', $fixedTimeSetting['日所定時間'])[0], 2, '0', STR_PAD_LEFT)]); ?>
                    時間
                    <?= $this->AspitFood->select('fullDayWorkFixedTimeShainMinute', $selectBox['minute'], ['val' => substr(explode('.', $fixedTimeSetting['日所定時間'])[1], 0, 2)]); ?>
                    分
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    PA
                </td>
                <td>
                    <?= $this->AspitFood->select('fullDayWorkFixedTimePAHour', $selectBox['hour'], ['val' => str_pad(explode('.', $fixedTimeSetting['日所定時間PA'])[0], 2, '0', STR_PAD_LEFT)]); ?>
                    時間
                    <?= $this->AspitFood->select('fullDayWorkFixedTimePAMinute', $selectBox['minute'], ['val' => substr(explode('.', $fixedTimeSetting['日所定時間PA'])[1], 0, 2)]); ?>
                    分
                </td>
            </tr>

            <tr>
                <td class="criteria-cell-label" colspan="3">
                    週/労働時間
                </td>
                <td>
                    <?= $this->AspitFood->text('weekWorkFixedTime', 3, ['class' => 'numeric-3', 'value' => h($fixedTimeSetting['週所定時間'])]); ?>
                    時間
                </td>
            </tr>

            <tr>
                <td class="criteria-cell-label" colspan="3">
                    週初曜日
                </td>
                <td>
                    <?= $this->AspitFood->select('weekStartDay', ['0' => '日曜', '1' => '月曜', '2' => '火曜', '3' => '水曜', '4' => '木曜', '5' => '金曜', '6' => '土曜'], ['val' => $fixedTimeSetting['週初曜日']]); ?>
                </td>
            </tr>

            <tr>
                <td class="criteria-cell-label" rowspan="3">
                    所定時間・所定日数　計算設定<br>
                    <br>
                    ＊月所定時間＝時間×月の日数÷７<br>
                    ＊月所定日数＝月の所定時間÷８

                </td>
                <td class="criteria-cell-label" colspan="2">
                    週/労働時間
                </td>
                <td>
                    <?= $this->AspitFood->text('monthFixedTimeForCalculate', 3, ['class' => 'numeric-3', 'value' => h($fixedTimeSetting['月換算時間'])]); ?>
                    時間
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    桁数
                </td>
                <td>
                    <?= $this->AspitFood->select('monthDigit', ['1' => '整数', '2' => '小数点以下1桁', '3' => '小数点以下2桁'], ['val' => $fixedTimeSetting['桁数']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    端数処理
                </td>
                <td>
                    <?= $this->AspitFood->select('monthHasuShori', ['1' => '切り上げ', '2' => '四捨五入', '3' => '切り捨て'], ['val' => $fixedTimeSetting['端数処理']]); ?>
                </td>
            </tr>
        </table>
        <div class="width-820px">
            <div class="flexbox-space-between right">
                <div id="loadFixedTimeFixedDayCountSetting_actionClearCriteria"
                     class="reset-criteria-button text-button">
                    所定時間・所定日数 計算実行
                </div>
            </div>
        </div>
        <br>
        <br>
        <br>

        <div class="width-600px">
            <div class="criteria-tab-area flexbox-space-between width-450px">
                <div id="loadTabNendo_1"
                     class="reset-criteria-button text-button"><?= h(substr($getsudo[0][0]['年月'], 0, 4)) ?>年度
                </div>
                <div id="loadTabNendo_2"
                     class="reset-criteria-button text-button"><?= h(substr($getsudo[1][0]['年月'], 0, 4)) ?>年度
                </div>
                <div id="loadTabNendo_3"
                     class="reset-criteria-button text-button"><?= h(substr($getsudo[2][0]['年月'], 0, 4)) ?>年度
                </div>

            </div>
            <?php for ($idx1 = 0; $idx1 <= 2; $idx1++): ?>
                <div class="<?= h($idx1 === 1 ? '' : 'display-none') ?>"
                     id="criteriaTabContent_<?= h($idx1 + 1) ?>">
                    <table id="detailTable_loadFixedTimeFixedDayCountSetting_<?= h($idx1 + 1) ?>" class="detail-table">
                        <thead>
                        <tr>
                            <td rowspan="2" class="width-300px">
                                月度
                            </td>
                            <td rowspan="2" class="width-50px">
                                日数
                            </td>
                            <td colspan="2">
                                <?= h($fixedTimeSetting['設定対象名称']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="width-100px">
                                所定時間
                            </td>
                            <td class="width-100px">
                                所定日数
                            </td>
                        </tr>
                        </thead>
                        <tbody>
                        <?php for ($idx2 = 0; $idx2 <= 11; $idx2++): ?>
                            <tr>
                                <td>
                                    <?= h((integer)substr($getsudo[$idx1][$idx2]['年月'], -2)) ?>
                                    月度：<?= h($getsudo[$idx1][$idx2]['範囲']) ?>
                                </td>
                                <td class="center-text">
                                    <?= h($getsudo[$idx1][$idx2]['日数']) ?>
                                    <?= $this->AspitFood->hidden('dayCount_' . h(substr($getsudo[$idx1][$idx2]['年月'], 0, 4) . substr($getsudo[$idx1][$idx2]['年月'], -2)), ['val' => $getsudo[$idx1][$idx2]['日数']]); ?>
                                </td>
                                <td class="center-text">
                                    <?= $this->AspitFood->text('monthFixedTime_' . h(substr($getsudo[$idx1][$idx2]['年月'], 0, 4) . substr($getsudo[$idx1][$idx2]['年月'], -2)), 6, ['class' => ' numeric-7', 'value' => isset($fixedTimeFixedDayCount[$getsudo[$idx1][$idx2]['年月']]['月所定時間']) ? $fixedTimeFixedDayCount[$getsudo[$idx1][$idx2]['年月']]['月所定時間'] + 0 !== 0 ? $fixedTimeFixedDayCount[$getsudo[$idx1][$idx2]['年月']]['月所定時間'] + 0 : '' : '']); ?>
                                </td>
                                <td class="center-text">
                                    <?= $this->AspitFood->text('monthFixedDayCount_' . h(substr($getsudo[$idx1][$idx2]['年月'], 0, 4) . substr($getsudo[$idx1][$idx2]['年月'], -2)), 2, ['class' => ' numeric-4', 'value' => isset($fixedTimeFixedDayCount[$getsudo[$idx1][$idx2]['年月']]['月所定日数']) ? $fixedTimeFixedDayCount[$getsudo[$idx1][$idx2]['年月']]['月所定日数'] + 0 !== 0 ? $fixedTimeFixedDayCount[$getsudo[$idx1][$idx2]['年月']]['月所定日数'] + 0 : '' : '']); ?>
                                </td>
                            </tr>
                        <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            <?php endfor; ?>


        </div>


    </div>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?= $this->AspitFood->hidden('tenpoCode_loadFixedTimeFixedDayCountSetting', ['val' => $fixedTimeSetting['店舗CD']]); ?>
<?= $this->AspitFood->hidden('gyotaiCode_loadFixedTimeFixedDayCountSetting', ['val' => $fixedTimeSetting['業態CD']]); ?>
<?= $this->AspitFood->hidden('nendo_1', ['val' => subStr($getsudo[0][0]['年月'], 0, 4)]); ?>
<?= $this->AspitFood->hidden('nendo_2', ['val' => subStr($getsudo[1][0]['年月'], 0, 4)]); ?>
<?= $this->AspitFood->hidden('nendo_3', ['val' => subStr($getsudo[2][0]['年月'], 0, 4)]); ?>
<?= $this->AspitFood->hidden('existSettingFlag', ['val' => $fixedTimeSetting['設定有無フラグ']]); ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadFixedTimeFixedDayCountSetting" value="<?= h($resultCode) ?>"/>

