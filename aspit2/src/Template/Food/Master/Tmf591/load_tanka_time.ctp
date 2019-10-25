<?php
//インポート
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $requestData
 * @var KintaiMaster  $kintaiMaster
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div class="">
    <table class="border-table settingTargetName">
        <thead>
        <tr>
            <td class="base-color"><?= h($requestData[0]['設定対象名称']) ?></td>
        </tr>
        </thead>
    </table>
</div>
<br><br>

<div id="detailArea_loadTankaTime">
    <table id="detailTable_loadTankaTime" class="criteria-table">
        <tr>

            <td class="criteria-cell-label name" rowspan="2">コード</td>
            <td class="criteria-cell-label name" rowspan="2">適用区分</td>
            <td class="criteria-cell-label name" rowspan="2">略称</td>
            <td class="criteria-cell-label name" rowspan="2">優先<br>順位</td>
            <td class="criteria-cell-label name" rowspan="2">基本単価UP設定</td>
            <td class="criteria-cell-label name" colspan="3"><?=h($kintaiMaster->getByColName('単価時間帯1名称') !== ''? $kintaiMaster->getByColName('単価時間帯1名称') : '単価時間帯1') ?></td>
            <td class="criteria-cell-label name" colspan="3"><?=h($kintaiMaster->getByColName('単価時間帯2名称') !== ''? $kintaiMaster->getByColName('単価時間帯2名称') : '単価時間帯2') ?></td>
            <td class="criteria-cell-label name" colspan="3"><?=h($kintaiMaster->getByColName('単価時間帯3名称') !== ''? $kintaiMaster->getByColName('単価時間帯3名称') : '単価時間帯3') ?></td>
            <td class="criteria-cell-label name" colspan="3"><?=h($kintaiMaster->getByColName('単価時間帯4名称') !== ''? $kintaiMaster->getByColName('単価時間帯4名称') : '単価時間帯4') ?></td>
            <td class="criteria-cell-label name" rowspan="2">残業設定</td>
            <td class="criteria-cell-label name" rowspan="2">適用対象</td>
        </tr>
        <tr>
            <?php for ($xIdx = 0; $xIdx <= 3; $xIdx++): ?>
                <td class="criteria-cell-label name">時間帯</td>
                <td class="criteria-cell-label name">深夜設定</td>
                <td class="criteria-cell-label name">UP設定</td>
            <?php endfor; ?>
        </tr>
        <tbody>
        <?php $settingCount = 0; ?>
        <?php $setApplyTarget = ''; ?>
        <?php foreach ($requestData as $key => $row): ?>
            <tr>
                <td class="table-cell-center"><?= h($row['適用区分']) ?></td>
                <td class="table-cell-center name"><span class="link-text tanka_time"><?= h($row['適用区分名']) ?></span>
                    <input type="hidden" class="record-apply" value="<?= h($row['適用区分']); ?>">
                    <input type="hidden" class="record-gyotai" value="<?= h($row['業態CD']); ?>">
                    <input type="hidden" class="record-tenpo" value="<?= h($row['店舗CD']); ?>">
                </td>
                <td class="table-cell-center name"><?= h($row['適用区分略称']) ?></td>
                <td class="table-cell-center name"><?= h($row['優先順位']) ?></td>
                <td class="table-cell-center name"><?= h($row['曜日単価UP設定区分'] === '1' ? $row['曜日単価乗算係数'] : $row['曜日単価加算係数']) ?>
                    <br><?= h($row['特別単価UP適用'] === '0' ? '' : '特別単価UP適用') ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価開始時間1']) ?></td>
                <td class="table-cell-center name"><?= h($row['深夜区分1'] === '1' ? '深夜' : '') ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価UP設定区分1'] === '1' ? $row['時間帯単価乗算係数1'] : $row['時間帯単価加算係数1']) ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価開始時間2']) ?></td>
                <td class="table-cell-center name"><?= h($row['深夜区分2'] === '1' ? '深夜' : '') ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価UP設定区分2'] === '1' ? $row['時間帯単価乗算係数2'] : $row['時間帯単価加算係数2']) ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価開始時間3']) ?></td>
                <td class="table-cell-center name"><?= h($row['深夜区分3'] === '1' ? '深夜' : '') ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価UP設定区分3'] === '1' ? $row['時間帯単価乗算係数3'] : $row['時間帯単価加算係数3']) ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価開始時間4']) ?></td>
                <td class="table-cell-center name"><?= h($row['深夜区分4'] === '1' ? '深夜' : '') ?></td>
                <td class="table-cell-center name"><?= h($row['時間帯単価UP設定区分4'] === '1' ? $row['時間帯単価乗算係数4'] : $row['時間帯単価加算係数4']) ?></td>
                <td class="table-cell-center name"><?= h($row['残業単価UP設定区分'] === '1' ? $row['残業単価乗算係数'] : $row['残業単価加算係数']) ?></td>
                <td class="table-cell-center name"><?php
                    $tempWeekDayAndHoliday = '';
                    $tempWeekDayAndHoliday .= $row['適用対象月曜'] === '1' ? '月曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象火曜'] === '1' ? '火曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象水曜'] === '1' ? '水曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象木曜'] === '1' ? '木曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象金曜'] === '1' ? '金曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象土曜'] === '1' ? '土曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象日曜'] === '1' ? '日曜、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象祝日'] === '1' ? '祝日、' : '';
                    $tempWeekDayAndHoliday .= $row['適用対象祝前日'] === '1' ? '祝前日、' : '';
                    $setApplyTarget .= $tempWeekDayAndHoliday;
                    $tempWeekDayAndHoliday = rtrim($tempWeekDayAndHoliday, '、');
                    ?>
                    <?= h($tempWeekDayAndHoliday) ?>
                    <?php
                    $tempSplit = explode(',', $row['適用対象期間']);
                    foreach ($tempSplit as $keyTargetTerm => $rowTargetTerm):
                        if ($keyTargetTerm !== 0 && $rowTargetTerm !== '') {
                            ?>
                            <br>
                        <?php } ?>
                        <?= h($rowTargetTerm) ?>
                    <?php endforeach; ?>
                </td>
            </tr>
            <?php $settingCount += 1; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <span id="spnInsertMessage_loadTankaTime" class="font_red display-none">※新たに設定を登録する場合、初めに上記リンクより基本設定を登録してください</span>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<input type="hidden" id="loadTankaTime_gyotaiCode" name="loadTankaTime_gyotaiCode"
       value="<?= h($requestData[0]['業態CD']) ?>"/>
<input type="hidden" id="loadTankaTime_tenpoCode" name="loadTankaTime_tenpoCode"
       value="<?= h($requestData[0]['店舗CD']) ?>"/>
<?php /*登録ﾃﾞｰﾀの存在ﾌﾗｸﾞ(削除ﾎﾞﾀﾝなどの表示制御に使用)*/ ?>
<input type="hidden" id="loadTankaTime_settingFlag" name="loadTankaTime_settingFlag"
       value="<?= h($requestData[0]['設定ﾌﾗｸﾞ']) ?>"/>
<?php /*設定の数(現時点で設定の数は基本設定と1～14まで)*/ ?>
<input type="hidden" id="loadTankaTime_settingCount" name="loadTankaTime_settingCount"
       value="<?= h($settingCount) ?>"/>
<?php /*設定されている適用対象の名称(例：「月曜、土曜、日曜、祝日、」)*/ ?>
<input type="hidden" id="loadTankaTime_setApplyTarget" name="loadTankaTime_setApplyTarget"
       value="<?= h($setApplyTarget) ?>"/>

<?php /*TODO:シフト画面実装まで シフト使用区分*/ ?>
<input type="hidden" id="loadTankaTime_shiftUserKubun" name="loadTankaTime_shiftUserKubun"
       value="<?= h($requestData[0]['kintaiMaster']['ｼﾌﾄ使用区分']) ?>"/>

<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
<input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadTankaTime" value="<?= h($resultCode) ?>"/>

