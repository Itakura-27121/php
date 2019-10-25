<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $deliveryPatternList
 */
?>

<div class="flexbox-space-between">
    <div class="title-main">追加配送パターン設定</div>
    <div>
        <div id="actionCloseLayer_loadLayerAddDeliveryPattern"
             class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
</div>
<div id="layerContainer_loadLayerOptionalDeliveryPattern" class="base-color-border">
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerAddDeliveryPattern" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerAddDeliveryPattern" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerAddDeliveryPattern', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerAddDeliveryPattern">
            <table id="detailTable_loadLayerOptionalDeliveryPattern" class="detail-table">
                <thead>
                <tr>
                    <td>対象</td>
                    <td>追加配送パターン</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($deliveryPatternList as $key => $row): ?>
                    <tr>
                        <td>
                            <?php if ($row['選択済'] === 2): ?>
                                ※
                            <?php else: ?>
                                <?= $this->AspitFood->checkbox('check_',
                                    ['id' => "deliveryPatternCheck_$key", 'class' => 'deliveryPatternCheck', 'checked' => $row['選択済']]); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden("deliveryPatternCode_$key", ['id' => "deliveryPatternCode_$key", 'val' => $row['配送ﾊﾟﾀｰﾝCD']]); ?>
                        </td>
                        <td>
                            <span id="deliveryPatternName_<?= h($key); ?>"><?= h($row['配送ﾊﾟﾀｰﾝ名称']); ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div>
                    ※メインの配送パターンに指定済みの配送パターン
                </div>
                <div class="text-button command-important command-button"
                     id="actionSetting_loadLayerOptionalDeliveryPattern">
                    設定
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>

    <?= $this->AspitFood->hidden('resultCode_loadLayerAddDeliveryPattern', ['value' => $resultCode]) ?>
