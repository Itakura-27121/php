<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $meisaiFormData
 * @var mixed[]       $requestData
 * @var array         $applyKubunSelect
 * @var string        $resultCode
 */
?>
<div id="loadLayerApplyKubunSettingLayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠データ適用区分設定</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="loadLayerApplyKubunSettingMessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="loadLayerApplyKubunSettingMessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
    <?php if($resultCode - 0 === 0): ?>
    <div id="settingTarget_loadLayerTankaTimeNameSetting">
        <table class="border-table settingTargetName" id="settingTargetTable_loadLayerTankaTimeNameSetting">
            <tr>
                <td class="base-color">
                    <span><?= h($requestData['設定対象名称']) ?></span>
                </td>
            </tr>
        </table>
    </div>

    <div id="detailArea_loadLayerApplyKubunSetting">
        <table id="detailTable_loadLayerApplyKubunSetting" class="detail-table">
            <thead>
            <tr>
                <td id="colKubun">区分</td>
                <td id="colApplyKubun">適用区分</td>
            </tr>
            </thead>
            <tbody>
            <?php for ($i = 1; $i <= 6; $i++) : ?>
                <tr>
                    <td class="table-cell-right">
                        <span><?= h($i) ?></span>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('applyKubun' . $i, $applyKubunSelect, ['class' => 'applyKubun', 'val' => $requestData['適用区分' . $i]]); ?>
                    </td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
    </div>

    <br><br>

    <div class="flexbox-flex-end">
        <?php if ($requestData['設定存在フラグ']): ?>
            <div class="request-action-button text-button" id="delete_loadLayerApplyKubunSetting">
                削除
            </div>
        <?php endif ?>
        <div class="request-action-button text-button" id="update_loadLayerApplyKubunSetting">
            更新
        </div>
    </div>

    <?php endif ?>
    <?= $this->AspitFood->hidden('tenpoCode_loadLayerApplyKubunSetting', ['val' => $meisaiFormData['tenpoCode']]); ?>
    <?= $this->AspitFood->hidden('resultCode_loadLayerApplyKubunSetting', ['val' => $resultCode]); ?>
    <?= $this->AspitFood->formEnd(); ?>
</div>

