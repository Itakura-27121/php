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

<div id="layerContainer_loadLayerKintaiDataRetouchSetting">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠データ修正</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiDataRetouchSetting"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerKintaiDataRetouchSetting">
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
    <div id="messageContainer_loadLayerKintaiDataRetouchSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiDataRetouchSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerKintaiDataRetouchSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerKintaiDataRetouchSetting">
            <table id="detailTable_loadLayerKintaiDataRetouchSetting" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">ＷＥＢ修正</td>
                    <td>
                        <?= $this->AspitFood->radio('webRetouch_loadLayerKintaiDataRetouchSetting', ['0' => '修正可', '1' => 'ＰＡのみ修正可', '2' => '修正不可'], ['val' => $resultList['修正区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">社員表示</td>
                    <td>
                        <?= $this->AspitFood->radio('shainDisplay_loadLayerKintaiDataRetouchSetting', ['0' => '表示', '1' => '非表示'], ['val' => $resultList['勤怠修正区分']]); ?>
                    </td>
                </tr>
            </table>
            <div class="flexbox-flex-end">
                <?php if($resultList['勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerKintaiDataRetouchSetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerKintaiDataRetouchSetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerKintaiDataRetouchSetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerKintaiDataRetouchSetting" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerKintaiDataRetouchSetting" value="<?= h($resultCode) ?>"/>
