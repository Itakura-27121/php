<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 * @var mixed[]       $requestData
 * @var mixed[]       $selectedDeliveryPatternCodeList
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 */
?>

<div class="flexbox-space-between">
    <div class="title-main">追加配送パターン設定</div>
    <div>
        <div id="actionCloseLayer_loadLayerAddDeliveryPatter" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
</div>
<div id="layerContainer_loadLayerAddDeliveryPattern" class="base-color-border">
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerAddDeliveryPattern', 'type' => 'post']); ?>
        <?= $this->AspitFood->hidden('addDeliveryPatternLayer_DeliveryPatternType', ['value' => $requestData['deliveryPatternType']]) ?>
        <div id="detailArea_loadLayerAddDeliveryPattern">
            <table id="detailTable_loadLayerAddDeliveryPattern" class="detail-table">
                <thead>
                <tr>
                    <td>対象</td>
                    <td>追加配送パターン</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($resultList as $key => $row): ?>
                    <tr>
                        <td>
                            <?php if ($requestData['mainDeliveryPatternCode'] === $row['code']): ?>
                                ※
                            <?php else: ?>
                                <?= $this->AspitFood->checkbox('deliveryPatternCheck',
                                    ['id' => "deliveryPatternCheck_$key", 'checked' => in_array($row['code'], $selectedDeliveryPatternCodeList) ? '1' : '0']); ?>
                                <?= $this->AspitFood->hidden('deliveryPatternCode_' . $key, ['val' => $row['code']]); ?>
                                <?= $this->AspitFood->hidden('deliveryPatternName_' . $key, ['val' => $row['name']]); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= h($row['name']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div>
                    ※メインの配送パターンに指定済みの配送パターン
                </div>
                <div class="text-button command-important command-button" id="actionSettingAddDeliveryPattern">
                    設定
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerAddDeliveryPattern" value="<?= h($resultCode) ?>"/>
