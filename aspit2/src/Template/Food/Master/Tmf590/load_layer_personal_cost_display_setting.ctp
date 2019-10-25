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

<div id="layerContainer_loadLayerPersonalCostDisplaySetting">
    <div class="flexbox-space-between">
        <div class="title-main">人件費表示</div>
        <div>
            <div id="actionCloseLayer_loadLayerPersonalCostDisplaySetting"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerPersonalCostDisplaySetting">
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
    <div id="messageContainer_loadLayerPersonalCostDisplaySetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerPersonalCostDisplaySetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerPersonalCostDisplaySetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerPersonalCostDisplaySetting">
            <table id="detailTable_loadLayerPersonalCostDisplaySetting" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">人件費表示</td>
                    <td>
                        <label>
                            <?= $this->AspitFood->checkbox('salaryOfHour_loadLayerPersonalCostDisplaySetting', ['id' => 'salaryOfHour_loadLayerPersonalCostDisplaySetting', 'checked' => $resultList['人件費表示時給者']]) ?>
                            時給者
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('salaryOfDay_loadLayerPersonalCostDisplaySetting', ['id' => 'salaryOfDay_loadLayerPersonalCostDisplaySetting', 'checked' => $resultList['人件費表示日給者']]) ?>
                            日給者
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('salaryOfMonth_loadLayerPersonalCostDisplaySetting', ['id' => 'salaryOfMonth_loadLayerPersonalCostDisplaySetting', 'checked' => $resultList['人件費表示月給者']]) ?>
                            月給者
                        </label>
                    </td>
                </tr>
            </table>
            <div class="flexbox-flex-end">
                <?php if($resultList['人件費表示設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerPersonalCostDisplaySetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button"
                     id="action_loadLayerPersonalCostDisplaySetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerPersonalCostDisplaySetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerPersonalCostDisplaySetting" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerPersonalCostDisplaySetting" value="<?= h($resultCode) ?>"/>
