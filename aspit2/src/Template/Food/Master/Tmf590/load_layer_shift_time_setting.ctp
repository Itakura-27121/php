<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 * @var array         $requestData
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="layerContainer_loadLayerShiftTimeSetting">
    <div class="flexbox-space-between">
        <div class="title-main">シフト時間</div>
        <div>
            <div id="actionCloseLayer_loadLayerShiftTimeSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerShiftTimeSetting">
        <table class="border-table settingTargetName">
            <tr>
                <td class="base-color">
                    <span><?= h($resultList['設定対象名称']) ?></span>
                </td>
            </tr>
        </table>
    </div>

    <br><br>

    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShiftTimeSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShiftTimeSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShiftTimeSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerShiftTimeSetting">
            <table id="detailTable_loadLayerShiftTimeSetting" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label width-100px">シフト開始時間</td>
                    <td>
                        <?= $this->AspitFood->select('shiftStartTimeHour_loadLayerShiftTimeSetting', $requestData['hourList'], ['val' => substr($resultList['開始時間'], 0, 2)]); ?>
                        ：
                        <?= $this->AspitFood->select('shiftStartTimeMinute_loadLayerShiftTimeSetting', ['00' => '00', '30' => '30'], ['val' => substr($resultList['開始時間'], -2)]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">シフト終了時間</td>
                    <td>
                        <?= $this->AspitFood->select('shiftEndTimeHour_loadLayerShiftTimeSetting', $requestData['hourList'], ['val' => substr($resultList['終了時間'], 0, 2)]); ?>
                        ：
                        <?= $this->AspitFood->select('shiftEndTimeMinute_loadLayerShiftTimeSetting', ['00' => '00', '30' => '30'], ['val' => substr($resultList['終了時間'], -2)]); ?>
                    </td>
                </tr>
            </table>
            <?= $resultList['日付切替時刻'] !== '' ? h('日付切替時刻：'.$resultList['日付切替時刻'].'(現在の設定値)') : h('') ?>
            <div class="flexbox-flex-end">
                <?php if($resultList['ｼﾌﾄ時間設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerShiftTimeSetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerShiftTimeSetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerShiftTimeSetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerShiftTimeSetting" value="<?= h($resultList['業態CD']) ?>"/>
        <input type="hidden" id="dateChangeTime_loadLayerShiftTimeSetting" value="<?= h($resultList['日付切替時刻']) ?>"/>

        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerShiftTimeSetting" value="<?= h($resultCode) ?>"/>
