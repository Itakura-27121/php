<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $resultList
 * @var PagingItem    $uriageTimeRangeList
 * @var array         $meisaiFormData
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

<div id="detailArea_loadKintaiShiftTimeRangeSetting">
    <div>
        <table class="border-table settingTargetName">
            <thead>
            <tr>
                <td class="base-color"><?= h($resultList['設定名称']) ?></td>
            </tr>
            </thead>
        </table>
    </div>

    <div id="loadKintaiShiftTimeRangeSetting_actionClearCriteria" class="clear-layer-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>

    <table id="detailTable_loadKintaiShiftTimeRangeSetting" class="criteria-table">
        <tr>
            <td class="criteria-cell-label table-cell-center width-70px">
                出力順
            </td>
            <td class="criteria-cell-label table-cell-center width-350px">
                時間帯名称
                <br>（全角２５文字まで）
            </td>
            <td class="criteria-cell-label table-cell-center width-100px">
                時間帯略称
                <br>（全角２文字まで）
            </td>
            <td class="criteria-cell-label table-cell-center width-120px">
                開始時間
            </td>
            <td class="criteria-cell-label table-cell-center width-70px">
                終了時間
            </td>
        </tr>
        <?php for ($idx = 1; $idx <= 10; $idx++) { ?>
            <tr>
                <td class="criteria-cell-label table-cell-center">
                    <?= h($idx) ?>
                </td>
                <td class="table-cell-center">
                    <?= $this->AspitFood->text('timeRangeName_' . $idx, 50, ['class' => 'width-350px','value' => $resultList['時間帯名称' . $idx]]); ?>
                </td>
                <td class="table-cell-center">
                    <?= $this->AspitFood->text('timeRangeShortName_' . $idx, 4, ['class' => 'width-70px','value' => $resultList['時間帯略称' . $idx]]); ?>
                </td>
                <td class="table-cell-center">
                    <?= $this->AspitFood->select('startTimeHour_' . $idx, $meisaiFormData['hourList'], ['class' => 'startTime', 'val' => substr($resultList['開始時刻' . $idx], 0, 2)]); ?>
                    ：
                    <?= $this->AspitFood->select('startTimeMinute_' . $idx, $meisaiFormData['minuteList'], ['class' => 'startTime', 'val' => substr($resultList['開始時刻' . $idx], -2)]); ?>
                </td>
                <td class="table-cell-center">
                    <span id="endTime_<?= h($idx) ?>"></span>
                    <?= $this->AspitFood->hidden('hidEndTime_' . $idx, ['class' => 'startTime', 'val' => $resultList['終了時刻' . $idx]]); ?>
                </td>
            </tr>
        <?php } ?>
    </table>
    <br>
    <br>

    <?php if ($uriageTimeRangeList) { ?>
        <table id="uriageTimeRangeSetting_loadKintaiShiftTimeRangeSetting" class="criteria-table">
            <tr>
                <td class="criteria-cell-label table-cell-center" colspan="3">
                    売上時間帯設定（<?= h($uriageTimeRangeList[0]['ﾃｰﾌﾞﾙﾀｲﾄﾙ'] ) ?>）
                </td>
            </tr>
            <?php foreach ($uriageTimeRangeList as $key => $row): ?>
                <tr>
                    <td class="criteria-cell-label table-cell-center">
                        <?= h($key + 1) ?>
                    </td>
                    <td class="width-400px">
                        <?= h($row['時間帯名称']) ?>
                    </td>
                    <td class="width-300px table-cell-center">
                        <?= h(str_pad($row['開始時間'], 2, '0', STR_PAD_LEFT)) ?>：<?= h(str_pad($row['開始分'], 2, '0', STR_PAD_LEFT)) ?>
                        　～　
                        <?= h(str_pad($row['終了時間'], 2, '0', STR_PAD_LEFT)) ?>：<?= h(str_pad($row['終了分'], 2, '0', STR_PAD_LEFT)) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php } ?>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<input type="hidden" id="tenpoCode_loadKintaiShiftTimeRangeSetting" value="<?= h($resultList['検索店舗CD']); ?>">
<input type="hidden" id="gyotaiCode_loadKintaiShiftTimeRangeSetting" value="<?= h($resultList['検索業態CD']); ?>">
<input type="hidden" id="ownSettingFlag_loadKintaiShiftTimeRangeSetting" value="<?= h($resultList['自設定ﾌﾗｸﾞ']); ?>">
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadKintaiShiftTimeRangeSetting" value="<?= h($resultCode) ?>"/>

