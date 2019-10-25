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

<div id="layerContainer_loadLayerDateChangeTimeSetting">
    <div class="flexbox-space-between">
        <div class="title-main">日付切替設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerDateChangeTimeSetting"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerDateChangeTimeSetting">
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
    <div id="messageContainer_loadLayerDateChangeTimeSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerDateChangeTimeSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerDateChangeTimeSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerDateChangeTimeSetting">
            <table id="detailTable_loadLayerDateChangeTimeSetting" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label width-100px">日付切替時刻</td>
                    <td>
                        <?= $this->AspitFood->select('dateChangeTimeHour_loadLayerDateChangeTimeSetting', $requestData['hourList'], ['val' => substr($resultList['日付切替時刻'], 0, 2)]); ?>
                        ：
                        <?= $this->AspitFood->select('dateChangeTimeMinute_loadLayerDateChangeTimeSetting', $requestData['minuteList'], ['val' => substr($resultList['日付切替時刻'], -2)]); ?>
                        <br>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label width-100px">日付切替区分</td>
                    <td>
                        <div id="divDateChangeKubun_loadLayerDateChangeTimeSetting">
                            <?= $this->AspitFood->radio('dateChangeTimeKubun_loadLayerDateChangeTimeSetting', ['0' => '日付切替時刻までを前日として扱う', '1' => '日付切替時刻までを当日として扱う'], ['val' => $resultList['日付切替区分']]); ?>
                        </div>
                    </td>
                </tr>
            </table>
            <?= $resultList['シフト開始時間'] !== '' ? h('シフト開始時間：' . $resultList['シフト開始時間'] . '(現在の設定値)') : h('') ?>
            <br>
            <?= $resultList['シフト終了時間'] !== '' ? h('シフト終了時間：' . $resultList['シフト終了時間'] . '(現在の設定値)') : h('') ?>
            <div class="flexbox-flex-end">
                <?php if($resultList['日付切替設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerDateChangeTimeSetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerDateChangeTimeSetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerDateChangeTimeSetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerDateChangeTimeSetting" value="<?= h($resultList['業態CD']) ?>"/>
        <input type="hidden" id="shiftTimeFrom_loadLayerDateChangeTimeSetting"
               value="<?= h($resultList['シフト開始時間']) ?>"/>
        <input type="hidden" id="shiftTimeTo_loadLayerDateChangeTimeSetting" value="<?= h($resultList['シフト終了時間']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerDateChangeTimeSetting" value="<?= h($resultCode) ?>"/>
