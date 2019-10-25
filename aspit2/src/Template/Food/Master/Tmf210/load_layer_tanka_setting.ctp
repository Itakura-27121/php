<?php
//インポート
use App\Controller\Food\Master\Item\Tmf210ShokuzaiData;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView      $this
 * ・コントローラーで設定したView変数
 * @var int                $resultCode
 * @var Tmf210ShokuzaiData $shokuzai
 */
?>

<div class="flexbox-space-between">
    <div class="title-main">単価設定</div>
    <div>
        <div id="actionCloseLayer_loadLayerTankaSettingLayer" class="layer-closer-1 layer-close-button text-button">
            閉じる
        </div>
    </div>
</div>
<div id="layerContainer_loadLayerTankaSettingLayer" class="base-color-border">
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerTankaSettingLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTankaSettingLayer" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTankaSettingLayer', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTankaSettingLayer">
            <?php $row_count = 3; ?>
            <table class="criteria-table">
                <tr>
                    <td class="criteria-cell-label"></td>
                    <?php for ($i = 0; $i < $row_count; $i++): ?>
                        <?php $num = mb_convert_kana(($i !== 0) ? ($i + 1) : '', 'N'); ?>
                        <td class="criteria-cell-label table-cell-center layerTankaNArea_<?= h($i + 1); ?>">
                            単価<?= h($num); ?></td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        新単価開始日
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td colspan="<?= h($row_count); ?>"><?= $this->AspitFood->nengappi('layerNewTankaBeginDate', 1, 1, $shokuzai->getDateValue('newTankaBeginDate'),
                            ['unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>
                        より適用されます
                        <?= $this->AspitFood->hidden('newTankaBeginDate', ['value' => $shokuzai->getValue('newTankaBeginDate')]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        本部新単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <?php for ($i = 0; $i < $row_count; $i++): ?>
                        <?php $suffix = ($i === 0) ? '' : '_' . ($i + 1); ?>
                        <td class="layerTankaNArea_<?= h($i + 1); ?>">
                            <?= $this->AspitFood->text('layerNewHonbuTanka' . $suffix, 10,
                                ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'placeholder' => '120',
                                 'value' => $shokuzai->getValue('newHonbuTanka' . $suffix)]); ?>
                            <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                        </td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        店舗新単価
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <?php for ($i = 0; $i < $row_count; $i++): ?>
                        <?php $suffix = ($i === 0) ? '' : '_' . ($i + 1); ?>
                        <td class="layerTankaNArea_<?= h($i + 1); ?>">
                            <?= $this->AspitFood->text('layerNewTenpoTanka' . $suffix, 13,
                                ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'placeholder' => '120',
                                 'value' => $shokuzai->getValue('newTenpoTanka' . $suffix)]); ?>
                            <span id="layerNewTenpoTankaLabel<?= $suffix; ?>"></span>
                            <br>
                            <?= $this->AspitFood->select('layerNewTenpoTankaKubun' . $suffix, Tmf210ShokuzaiData::getTankaKubunList(),
                                ['class' => 'width-select-short tanka-input', 'value' => $shokuzai->getValue('newTenpoTankaKubun' . $suffix)]); ?>
                            <span class="form-input-validation tenpoTankaDigitInfo">（整数7桁、小数2桁以内）</span>
                        </td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label layerTankaNArea_<?= h($i + 1); ?>">単価終了日</td>
                    <td colspan="<?= h($row_count); ?>"><span id="layerTankaEndDateLabel"></span></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">本部単価</td>
                    <?php for ($i = 0; $i < $row_count; $i++): ?>
                        <?php $suffix = ($i === 0) ? '' : '_' . ($i + 1); ?>
                        <td class="layerTankaNArea_<?= h($i + 1); ?>">
                            <?= $this->AspitFood->hidden('layerHonbuTanka' . $suffix, ['value' => $shokuzai->getValue('honbuTanka' . $suffix)]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('honbuTanka' . $suffix), 2, true)); ?></span>
                        </td>
                    <?php endfor; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label layerTankaNArea_<?= h($i + 1); ?>">店舗単価</td>
                    <?php for ($i = 0; $i < $row_count; $i++): ?>
                        <?php $suffix = ($i === 0) ? '' : '_' . ($i + 1); ?>
                        <td class="layerTankaNArea_<?= h($i + 1); ?>">
                            <?= $this->AspitFood->hidden('layerTenpoTanka' . $suffix, ['value' => $shokuzai->getValue('tenpoTanka' . $suffix)]) ?>
                            <span><?= h(Tmf210ShokuzaiData::getNumberFormat($shokuzai->getValue('tenpoTanka' . $suffix), 2, true)); ?></span>
                            <span id="layerTenpoTankaLabel<?= $suffix; ?>"></span>
                            <br>
                            <?= $this->AspitFood->hidden('layerTenpoTankaKubun' . $suffix, ['value' => $shokuzai->getValue('tenpoTankaKubun' . $suffix)]) ?>
                            <span>（<?= Tmf210ShokuzaiData::getTankaKubunList()[$shokuzai->getValue('tenpoTankaKubun' . $suffix)]; ?>
                                ）</span>
                        </td>
                    <?php endfor; ?>
                </tr>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionSetting_loadLayerTankaSettingLayer">
                    単価反映
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>

    <?= $this->AspitFood->hidden('resultCode_loadLayerTankaSettingLayer', ['value' => $resultCode]) ?>
