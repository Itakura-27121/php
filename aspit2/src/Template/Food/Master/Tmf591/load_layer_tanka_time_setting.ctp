<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $tankaTimeSetting
 * @var array         $tankaTimeTerm
 * @var array         $selectBoxDataList
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="layerContainer_loadLayerTankaTimeSetting">
    <div class="flexbox-space-between">
        <div class="title-main">単価時間帯設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerTankaTimeSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerTankaTimeSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTankaTimeSetting" class="notice-message"></span>
        </div>
    </div>
    <div id="isanPersonalCostByTenpo" class="display-none">
        <div class="flexbox-center">
            <span class="font_red" style="text-align: center">
                <br><br>
人件費項目(交通費区分含む)、単価項目が変更されています。<br><br>

変更前に人件費に関わるメニューにて更新処理を行っている場合など、<br>
計算結果が異なってくる場合がありますので、<br>
必要に応じて「違算人件費チェック／再計算」で再計算処理を行ってください。<br>
            </span>
        </div>
        <div class="flexbox-center">
            <div id="toIsanPersonalCostButton" class="clear-layer-criteria-button text-button">
                違算人件費チェック/再計算へ
            </div>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTankaTimeSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTankaTimeSetting">
            <div id="contentArea_loadLayerTankaTimeSetting">

                <table id="detailTable_loadLayerTankaTimeSetting" class="detail-table">
                    <thead>
                    <tr>

                        <td class="criteria-cell-label name width-130px" rowspan="2"><span
                                    class="baseSettingNotDisplay">適用区分名</span>
                        </td>
                        <td class="criteria-cell-label name width-80px" rowspan="2">優先順位</td>
                        <td class="criteria-cell-label code baseSettingNotDisplay" rowspan="2">基本単価UP設定</td>
                        <td class="criteria-cell-label name" colspan="5">単価時間帯設定</td>
                        <td class="criteria-cell-label name  width-80px" rowspan="2">残業設定</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label name">Ｎｏ</td>
                        <td class="criteria-cell-label name">名称</td>
                        <td class="criteria-cell-label name width-200px">時間帯</td>
                        <td class="criteria-cell-label name">深夜設定</td>
                        <td class="criteria-cell-label name">UP設定</td>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td rowspan="4" class="center-text">
                            <div class="baseSettingNotDisplay">
                                名称<br>(全角１０文字まで)<br>
                                <?= $this->AspitFood->text('applyKubunName', 20, ['class' => 'width-full', 'value' => $tankaTimeSetting['適用区分名']]); ?>
                                <br><br>
                                略称<br>(全角５文字まで)
                                <?= $this->AspitFood->text('applyKubunShortName', 20, ['class' => 'width-full', 'value' => $tankaTimeSetting['適用区分略称']]); ?>
                            </div>
                            <span class="display-none baseSettingDisplay">基本設定</span>
                        </td>
                        <td rowspan="4" class="table-cell-center">
                            <?php if($tankaTimeSetting['適用区分'] === '0'): ?>
                                99
                                <?= $this->AspitFood->hidden('priorityRanking', ['value' => '99']); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->text('priorityRanking', 2, ['class' => 'numeric-4', 'value' => $tankaTimeSetting['優先順位']]); ?>
                            <?php endif ?>
                        </td>
                        <td rowspan="4" class="baseSettingNotDisplay">
                            <?= $this->AspitFood->text('weekDayTankaUp', 6, ['class' => 'numeric-8', 'value' => $tankaTimeSetting['曜日単価UP設定区分'] === '0' ? $tankaTimeSetting['曜日単価加算係数'] : $tankaTimeSetting['曜日単価乗算係数']]); ?>
                            <?= $this->AspitFood->select('weekDayTankaUpKubun', ['0' => '円UP', '1' => '％UP'], ['val' => $tankaTimeSetting['曜日単価UP設定区分']]); ?>
                            <br>
                            <label>
                                <?= $this->AspitFood->checkbox('specialTankaUpApply', ['id' => 'specialTankaUpApply', 'checked' => $tankaTimeSetting['特別単価UP適用']]) ?>
                                従業員マスタの単価1～4にも<br>　　　UP設定を適用する
                            </label>
                        </td>
                        <td>
                            １
                        </td>
                        <td>
                            <?= h($tankaTimeSetting['単価時間帯名称1']) ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('timeRangeStartTimeHour1', $selectBoxDataList['hourList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間1'], 0, 2)]); ?>
                            ：
                            <?= $this->AspitFood->select('timeRangeStartTimeMinute1', $selectBoxDataList['minuteList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間1'], -2)]); ?>
                            ～
                            <span id="timeRangeEndTime1"></span>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('midnightSetting1', ['0' => '', '1' => '深夜'], ['val' => $tankaTimeSetting['深夜区分1']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('timeRangeTanka1', 6, ['class' => 'numeric-8', 'value' => $tankaTimeSetting['時間帯単価UP設定区分1'] === '0' ? $tankaTimeSetting['時間帯単価加算係数1'] : $tankaTimeSetting['時間帯単価乗算係数1']]); ?>
                            <?= $this->AspitFood->select('timeRangeTankaKubun1', ['0' => '円UP', '1' => '％UP'], ['val' => $tankaTimeSetting['時間帯単価UP設定区分1']]); ?>
                        </td>
                        <td id="overtimeWorkTankaColumn" rowspan="4">
                            <?= $this->AspitFood->text('overtimeWorkTankaUp', 6, ['class' => 'numeric-8', 'value' => $tankaTimeSetting['残業単価UP設定区分'] === '0' ? $tankaTimeSetting['残業単価加算係数'] : $tankaTimeSetting['残業単価乗算係数']]); ?>
                            <?= $this->AspitFood->select('overtimeWorkTankaUpKubun', ['0' => '円UP', '1' => '％UP'], ['val' => $tankaTimeSetting['残業単価UP設定区分']]); ?>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            ２
                        </td>
                        <td>
                            <?= h($tankaTimeSetting['単価時間帯名称2']) ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('timeRangeStartTimeHour2', $selectBoxDataList['hourList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間2'], 0, 2)]); ?>
                            ：
                            <?= $this->AspitFood->select('timeRangeStartTimeMinute2', $selectBoxDataList['minuteList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間2'], -2)]); ?>
                            ～
                            <span id="timeRangeEndTime2"></span>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('midnightSetting2', ['0' => '', '1' => '深夜'], ['val' => $tankaTimeSetting['深夜区分2']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('timeRangeTanka2', 6, ['class' => 'numeric-8', 'value' => $tankaTimeSetting['時間帯単価UP設定区分2'] === '0' ? $tankaTimeSetting['時間帯単価加算係数2'] : $tankaTimeSetting['時間帯単価乗算係数2']]); ?>
                            <?= $this->AspitFood->select('timeRangeTankaKubun2', ['0' => '円UP', '1' => '％UP'], ['val' => $tankaTimeSetting['時間帯単価UP設定区分2']]); ?>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            ３
                        </td>
                        <td>
                            <?= h($tankaTimeSetting['単価時間帯名称3']) ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('timeRangeStartTimeHour3', $selectBoxDataList['hourList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間3'], 0, 2)]); ?>
                            ：
                            <?= $this->AspitFood->select('timeRangeStartTimeMinute3', $selectBoxDataList['minuteList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間3'], -2)]); ?>
                            ～
                            <span id="timeRangeEndTime3"></span>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('midnightSetting3', ['0' => '', '1' => '深夜'], ['val' => $tankaTimeSetting['深夜区分3']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('timeRangeTanka3', 6, ['class' => 'numeric-8', 'value' => $tankaTimeSetting['時間帯単価UP設定区分3'] === '0' ? $tankaTimeSetting['時間帯単価加算係数3'] : $tankaTimeSetting['時間帯単価乗算係数3']]); ?>
                            <?= $this->AspitFood->select('timeRangeTankaKubun3', ['0' => '円UP', '1' => '％UP'], ['val' => $tankaTimeSetting['時間帯単価UP設定区分3']]); ?>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            ４
                        </td>
                        <td>
                            <?= h($tankaTimeSetting['単価時間帯名称4']) ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('timeRangeStartTimeHour4', $selectBoxDataList['hourList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間4'], 0, 2)]); ?>
                            ：
                            <?= $this->AspitFood->select('timeRangeStartTimeMinute4', $selectBoxDataList['minuteList'], ['class' => 'timeRangeStartTime', 'val' => substr($tankaTimeSetting['時間帯単価開始時間4'], -2)]); ?>
                            ～
                            <span id="timeRangeEndTime4"></span>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('midnightSetting4', ['0' => '', '1' => '深夜'], ['val' => $tankaTimeSetting['深夜区分4']]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('timeRangeTanka4', 6, ['class' => 'numeric-8', 'value' => $tankaTimeSetting['時間帯単価UP設定区分4'] === '0' ? $tankaTimeSetting['時間帯単価加算係数4'] : $tankaTimeSetting['時間帯単価乗算係数4']]); ?>
                            <?= $this->AspitFood->select('timeRangeTankaKubun4', ['0' => '円UP', '1' => '％UP'], ['val' => $tankaTimeSetting['時間帯単価UP設定区分4']]); ?>
                        </td>
                    </tr>

                    </tbody>
                </table>
                <div class="flexbox-flex-end">
                    <div id="initialize_loadLayerTankaTimeSetting" class="clear-layer-criteria-button text-button">
                        初期設定
                    </div>
                </div>

                <br><br>
                <div class="baseSettingNotDisplay">
                    <table id="detail-table-applyTargetTermKubun" class="border-table">
                        <tr>
                            <td id="labelApplyTargetTermKubun" class="base-color">
                                適用対象期間区分
                            </td>
                            <td>
                                <?= $this->AspitFood->radio('applyTargetTermKubun', ['0' => '適用対象', '1' => '適用期間'], ['val' => $tankaTimeSetting['適用対象期間区分'], 'class' => 'applyTargetTermKubun shiftNoUseColumn']); ?>
                            </td>
                        </tr>
                    </table>

                    <div id="div-table-applyTarget">
                        <table id="detail-table-applyTarget" class="detail-table">
                            <thead>
                            <tr>
                                <td class="criteria-cell-label name">
                                    適用対象
                                </td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetMonday', ['class' => 'shiftNoUseColumn', 'id' => 'applyTargetMonday', 'checked' => $tankaTimeSetting['適用対象月曜']]) ?>
                                        月曜
                                    </label>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetTuesday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetTuesday', 'checked' => $tankaTimeSetting['適用対象火曜']]) ?>
                                        火曜
                                    </label>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetWednesday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetWednesday', 'checked' => $tankaTimeSetting['適用対象水曜']]) ?>
                                        水曜
                                    </label>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetThursday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetThursday', 'checked' => $tankaTimeSetting['適用対象木曜']]) ?>
                                        木曜
                                    </label>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetFriday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetFriday', 'checked' => $tankaTimeSetting['適用対象金曜']]) ?>
                                        金曜
                                    </label>
                                    <br><br>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetSaturday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetSaturday', 'checked' => $tankaTimeSetting['適用対象土曜']]) ?>
                                        土曜
                                    </label>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetSunday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetSunday', 'checked' => $tankaTimeSetting['適用対象日曜']]) ?>
                                        日曜
                                    </label>
                                    <br><br>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetHoliday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetHoliday', 'checked' => $tankaTimeSetting['適用対象祝日']]) ?>
                                        祝日
                                    </label>
                                    <label>
                                        <?= $this->AspitFood->checkbox('applyTargetHolidayYesterday', ['class' => 'shiftNoUseColumn','id' => 'applyTargetHolidayYesterday', 'checked' => $tankaTimeSetting['適用対象祝前日']]) ?>
                                        祝前日
                                    </label>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                        <div class="margin-top-10px">
                        <span id="applyTargetMessage_loadLayerTankaTimeSetting">
                            他の単価時間設定で選択済みの適用対象は選択できません
                        </span>
                        </div>
                    </div>

                    <div id="div-table-applyTerm">
                        <table id="detail-table-applyTerm" class="detail-table">
                            <thead>
                            <tr>
                                <td colspan="4">
                                    適用期間
                                </td>
                            </tr>
                            <tr>
                                <td class="width-800px">
                                    設定日付
                                </td>
                                <td>
                                    範囲選択
                                </td>
                                <td>
                                    単位選択
                                </td>
                                <td>
                                    クリア
                                </td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr id="templateApplyTerm" class="display-none">
                                <td>
                                    <div id="applyTermDateLine" class="applyTermDateLine">
                                        <?= $this->AspitFood->nengappi('applyTermSettingDateFrom', 1900, 2999, '', ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select applyTermSettingDateFrom shiftNoUseColumn']); ?>
                                        ～
                                        <?= $this->AspitFood->nengappi('applyTermSettingDateTo', 1900, 2999, '', ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select applyTermSettingDateTo shiftNoUseColumn']); ?>
                                    </div>


                                    <div id="applyTermMonthDayLine" class="applyTermMonthDayLine">
                                        <?= $this->AspitFood->select('applyTermSettingMonthFrom', $selectBoxDataList['monthList'], ['class' => 'applyTermSettingMonthFrom shiftNoUseColumn']); ?>
                                        月
                                        <?= $this->AspitFood->select('applyTermSettingDayFrom', $selectBoxDataList['dayList'], ['class' => 'applyTermSettingDayFrom shiftNoUseColumn']); ?>
                                        日
                                        ～
                                        <?= $this->AspitFood->select('applyTermSettingMonthTo', $selectBoxDataList['monthList'], ['class' => 'applyTermSettingMonthTo shiftNoUseColumn']); ?>
                                        月
                                        <?= $this->AspitFood->select('applyTermSettingDayTo', $selectBoxDataList['dayList'], ['class' => 'applyTermSettingDayTo shiftNoUseColumn']); ?>
                                        日
                                        <input type="hidden" class="line-number" value="0">
                                    </div>
                                </td>
                                <td>
                                    <?= $this->AspitFood->radio('applyTermRangeKubun', ['0' => '日指定', '1' => '期間指定'], ['val' => '1', 'class' => 'applyTermRangeKubun shiftNoUseColumn']); ?>
                                    <input type="hidden" class="line-number" value="0">
                                </td>
                                <td>
                                    <?= $this->AspitFood->radio('applyTermUnitKubun', ['0' => '年月日', '1' => '月日'], ['val' => '0', 'class' => 'applyTermUnitKubun shiftNoUseColumn']); ?>
                                    <input type="hidden" class="line-number" value="0">
                                </td>
                                <td>
                                    <div id="lineClearButton" class="reset-criteria-button text-button clear">
                                        クリア
                                    </div>
                                </td>
                            </tr>
                            <?php
                            $xIdx = 1;
                            foreach ($tankaTimeTerm as $key => $row): ?>
                                <tr id="applyTermLine-<?= h($row['適用期間NO']) ?>">
                                    <td>
                                        <div id="applyTermDateLine-<?= h($row['適用期間NO']) ?>">
                                            <?= $this->AspitFood->nengappi('applyTermSettingDateFrom-' . $row['適用期間NO'], 1900, 2999, $row['適用開始年月日'], ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select applyTermSettingDateFrom']); ?>
                                            ～
                                            <?= $this->AspitFood->nengappi('applyTermSettingDateTo-' . $row['適用期間NO'], 1900, 2999, $row['適用終了年月日'], ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select applyTermSettingDateTo']); ?>
                                        </div>

                                        <div id="applyTermMonthDayLine-<?= h($row['適用期間NO']) ?>">
                                            <?= $this->AspitFood->select('applyTermSettingMonthFrom-' . $row['適用期間NO'], $selectBoxDataList['monthList'], ['class' => 'shiftNoUseColumn','val' => substr($row['適用開始月日'], 0, 2)]); ?>
                                            月
                                            <?= $this->AspitFood->select('applyTermSettingDayFrom-' . $row['適用期間NO'], $selectBoxDataList['dayList'], ['class' => 'shiftNoUseColumn','val' => substr($row['適用開始月日'], -2)]); ?>
                                            日
                                            ～
                                            <?= $this->AspitFood->select('applyTermSettingMonthTo-' . $row['適用期間NO'], $selectBoxDataList['monthList'], ['class' => 'shiftNoUseColumn','val' => substr($row['適用終了月日'], 0, 2)]); ?>
                                            月
                                            <?= $this->AspitFood->select('applyTermSettingDayTo-' . $row['適用期間NO'], $selectBoxDataList['dayList'], ['class' => 'shiftNoUseColumn','val' => substr($row['適用終了月日'], -2)]); ?>
                                            日
                                            <input type="hidden" class="line-number" value="<?= ($row['適用期間NO']) ?>">
                                        </div>
                                    </td>
                                    <td>
                                        <?= $this->AspitFood->radio('applyTermRangeKubun-' . $row['適用期間NO'], ['0' => '日指定', '1' => '期間指定'], ['val' => $row['適用範囲区分'], 'class' => 'applyTermRangeKubun shiftNoUseColumn shiftNoUseColumn']); ?>
                                        <input type="hidden" class="line-number" value="<?= ($row['適用期間NO']) ?>">
                                    </td>
                                    <td>
                                        <?= $this->AspitFood->radio('applyTermUnitKubun-' . $row['適用期間NO'], ['0' => '年月日', '1' => '月日'], ['val' => $row['適用単位区分'], 'class' => 'applyTermUnitKubun shiftNoUseColumn shiftNoUseColumn']); ?>
                                        <input type="hidden" class="line-number" value="<?= ($row['適用期間NO']) ?>">
                                    </td>
                                    <td>
                                        <div id="lineClearButton-<?= h($row['適用期間NO']) ?>" class="reset-criteria-button text-button clear">
                                            クリア
                                        </div>
                                        <input type="hidden" class="line-number" value="<?= ($row['適用期間NO']) ?>">
                                    </td>
                                </tr>
                                <?php
                                $xIdx += 1;
                            endforeach; ?>
                            <?php if($tankaTimeSetting['複写フラグ'] === 0){ ?>
                            <tr id="applyTermLine-<?= h((string)$xIdx) ?>">
                                <td>
                                    <div id="applyTermDateLine-<?= h((string)$xIdx) ?>">
                                        <?= $this->AspitFood->nengappi('applyTermSettingDateFrom-' . (string)$xIdx, 1900, 2999, '', ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select applyTermSettingDateFrom shiftNoUseColumn']); ?>
                                        ～
                                        <?= $this->AspitFood->nengappi('applyTermSettingDateTo-' . (string)$xIdx, 1900, 2999, '', ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select applyTermSettingDateTo shiftNoUseColumn']); ?>
                                    </div>
                                    <div id="applyTermMonthDayLine-<?= h((string)$xIdx) ?>">
                                        <?= $this->AspitFood->select('applyTermSettingMonthFrom-' . (string)$xIdx, $selectBoxDataList['monthList'], ['class' => 'shiftNoUseColumn']); ?>
                                        月
                                        <?= $this->AspitFood->select('applyTermSettingDayFrom-' . (string)$xIdx, $selectBoxDataList['dayList'], ['class' => 'shiftNoUseColumn']); ?>
                                        日
                                        ～
                                        <?= $this->AspitFood->select('applyTermSettingMonthTo-' . (string)$xIdx, $selectBoxDataList['monthList'], ['class' => 'shiftNoUseColumn']); ?>
                                        月
                                        <?= $this->AspitFood->select('applyTermSettingDayTo-' . (string)$xIdx, $selectBoxDataList['dayList'], ['class' => 'shiftNoUseColumn']); ?>
                                        日
                                        <input type="hidden" class="line-number" value="<?= ((string)$xIdx) ?>">
                                    </div>

                                </td>
                                <td>
                                    <?= $this->AspitFood->radio('applyTermRangeKubun-' . (string)$xIdx, ['0' => '日指定', '1' => '期間指定'], ['val' => '1', 'class' => 'applyTermRangeKubun shiftNoUseColumn']); ?>
                                    <input type="hidden" class="line-number" value="<?= ((string)$xIdx) ?>">
                                </td>
                                <td>
                                    <?= $this->AspitFood->radio('applyTermUnitKubun-' . (string)$xIdx, ['0' => '年月日', '1' => '月日'], ['val' => '0', 'class' => 'applyTermUnitKubun shiftNoUseColumn']); ?>
                                    <input type="hidden" class="line-number" value="<?= ((string)$xIdx) ?>">
                                </td>
                                <td>
                                    <div id="lineClearButton-<?= h((string)$xIdx) ?>" class="reset-criteria-button text-button clear">
                                        クリア
                                    </div>
                                    <input type="hidden" class="line-number" value="<?= ($row['適用期間NO']) ?>">
                                </td>
                            </tr>
                            <?php }
                            else{
                                //足すはずだった空行分引く
                                $xIdx--;
                            }
                            ?>
                            </tbody>
                        </table>
                        <input type="hidden" id="lineCount" value="<?= ((string)$xIdx) ?>">

                        <div id="loadLayerTankaTimeSetting_actionAddTerm"
                             class="clear-layer-criteria-button text-button">
                            期間追加
                        </div>
                    </div>
                </div>

                <div class="flexbox-flex-end">
                    <div class="text-button command-important command-button" id="duplicate_loadLayerTankaTimeSetting">
                        複写
                    </div>
                    <div class="text-button command-important command-button" id="delete_loadLayerTankaTimeSetting">
                        削除
                    </div>
                    <div class="text-button command-important command-button" id="update_loadLayerTankaTimeSetting">
                        更新or登録
                    </div>
                    <input type="hidden" id="loadLayerTankaTimeSetting_gyotaiCode"
                           value="<?= h($tankaTimeSetting['業態CD']) ?>">
                    <input type="hidden" id="loadLayerTankaTimeSetting_tenpoCode"
                           value="<?= h($tankaTimeSetting['店舗CD']) ?>">
                    <input type="hidden" id="loadLayerTankaTimeSetting_applyKubun"
                           value="<?= h($tankaTimeSetting['適用区分']) ?>">
                    <input type="hidden" id="loadLayerTankaTimeSetting_insertMode"
                           value="<?= h($tankaTimeSetting['登録モード']) ?>">
                    <input type="hidden" id="forCheckYear"
                           value="2000">
                    <input type="hidden" id="loadLayerTankaTimeSetting_layer_top">
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerTankaTimeSetting" value="<?= h($resultCode) ?>"/>
