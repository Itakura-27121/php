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

<div id="layerContainer_loadLayerTankaTimeNameSetting">
    <div class="flexbox-space-between">
        <div class="title-main">単価時間帯名称</div>
        <div>
            <div id="actionCloseLayer_loadLayerTankaTimeNameSetting"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerTankaTimeNameSetting">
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
    <div id="messageContainer_loadLayerTankaTimeNameSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTankaTimeNameSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTankaTimeNameSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTankaTimeNameSetting">
            <table id="detailTable_loadLayerTankaTimeNameSetting" class="detail-table">
                <thead>
                <tr>
                    <td>Ｎｏ</td>
                    <td>名称<br>(全角５文字まで)</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="center-text">
                        1
                    </td>
                    <td>
                        <?= $this->AspitFood->text('tankaTimeName1_loadLayerTankaTimeNameSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['単価時間帯1名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        2
                    </td>
                    <td>
                        <?= $this->AspitFood->text('tankaTimeName2_loadLayerTankaTimeNameSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['単価時間帯2名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        3
                    </td>
                    <td>
                        <?= $this->AspitFood->text('tankaTimeName3_loadLayerTankaTimeNameSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['単価時間帯3名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        4
                    </td>
                    <td>
                        <?= $this->AspitFood->text('tankaTimeName4_loadLayerTankaTimeNameSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['単価時間帯4名称']]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <?php if($resultList['単価時間名称設定ﾌﾗｸﾞ'] === '1'){?>
                    <div class="text-button command-important command-button" id="delete_loadLayerTankaTimeNameSetting">
                        削除
                    </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerTankaTimeNameSetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerTankaTimeNameSetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerTankaTimeNameSetting" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->hidden('tankaTimeRangeUsingCount_loadLayerTankaTimeNameSetting', ['value' => $resultList['単価時間帯使用数']]) ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerTankaTimeNameSetting" value="<?= h($resultCode) ?>"/>
