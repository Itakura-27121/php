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

<div id="layerContainer_loadLayerTrafficCostLimit">
    <div class="flexbox-space-between">
        <div class="title-main">交通費上限</div>
        <div>
            <div id="actionCloseLayer_loadLayerTrafficCostLimit" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerTrafficCostLimit">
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
    <div id="messageContainer_loadLayerTrafficCostLimit" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTrafficCostLimit" class="notice-message"></span>
        </div>
    </div>
    <div id="isanPersonalCost_loadLayerTrafficCostLimit" class="display-none">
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
            <div id="toIsanPersonalCostButton_loadLayerTrafficCostLimit" class="clear-layer-criteria-button text-button">
                違算人件費チェック/再計算へ
            </div>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTrafficCostLimit', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTrafficCostLimit">
            <table class="criteria-table">
                <tr>
                    <td class="criteria-cell-label width-100px">交通費(円)</td>
                    <td>
                        <?= $this->AspitFood->text('trafficCostLimit_loadLayerTrafficCostLimit', 8, ['class' => 'numeric-8', 'value' => (int)$resultList['交通費上限']  !== 0 ? (int)$resultList['交通費上限']  : '']); ?>
                    </td>
                </tr>
            </table>
            <div class="flexbox-flex-end">
                <?php if($resultList['交通費設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerTrafficCostLimit">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerTrafficCostLimit">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerTrafficCostLimit" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerTrafficCostLimit" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerTrafficCostLimit" value="<?= h($resultCode) ?>"/>
