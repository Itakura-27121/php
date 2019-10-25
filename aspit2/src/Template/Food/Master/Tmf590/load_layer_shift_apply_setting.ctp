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

<div id="layerContainer_loadLayerShiftApplySetting">
    <div class="flexbox-space-between">
        <div class="title-main">シフト申請設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerShiftApplySetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerShiftApplySetting">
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
    <div id="messageContainer_loadLayerShiftApplySetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShiftApplySetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShiftApplySetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerShiftApplySetting">
            <table id="detailTable_loadLayerShiftApplySetting" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">シフト申請</td>
                    <td>
                        <?= $this->AspitFood->select('shiftApplyFrom_loadLayerShiftApplySetting', $requestData['shiftApplyStartList'], ['val' => $resultList['申請開始区分']]); ?>
                        から
                        <?= $this->AspitFood->select('shiftApplyToNone_loadLayerShiftApplySetting', ['0' => '設定なし'], ['val' => $resultList['申請期間区分'], 'class' => 'display-none']); ?>
                        <?= $this->AspitFood->select('shiftApplyToWeek_loadLayerShiftApplySetting', ['1' => '１週間', '2' => '２週間'], ['val' => $resultList['申請期間区分'], 'class' => 'display-none']); ?>
                        <?= $this->AspitFood->select('shiftApplyToMonth_loadLayerShiftApplySetting', ['3' => '１ヶ月間'], ['val' => $resultList['申請期間区分'], 'class' => 'display-none']); ?>
                        のシフト申請を行う
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">週初曜日</td>
                    <td>
                        <?= $this->AspitFood->radio('weekStartDay_loadLayerShiftApplySetting', ['0' => '日曜', '1' => '月曜', '2' => '火曜', '3' => '水曜', '4' => '木曜', '5' => '金曜', '6' => '土曜'], ['val' => $resultList['週初曜日']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">申請期限</td>
                    <td>
                        <?= $this->AspitFood->select('applyLimit_loadLayerShiftApplySetting', $requestData['shiftApplyLimitList'], ['val' => $resultList['ｼﾌﾄ申請締']]); ?>
                        <?= $this->AspitFood->radio('shiftApplyLimitKubun_loadLayerShiftApplySetting', ['0' => '日前', '1' => '週間前'], ['val' => $resultList['ｼﾌﾄ申請区分']]); ?>
                    </td>
                </tr>
            </table>
            <div class="flexbox-flex-end">
                <?php if($resultList['ｼﾌﾄ申請設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerShiftApplySetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerShiftApplySetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerShiftApplySetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerShiftApplySetting" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerShiftApplySetting" value="<?= h($resultCode) ?>"/>
