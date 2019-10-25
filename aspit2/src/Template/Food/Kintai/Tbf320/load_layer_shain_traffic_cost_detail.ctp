<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $trafficCostData
 * @var array         $requestData
 * @var array         $meisaiData
 * @var string        $resultMessage
 */
?>

<div id="layerContainer_loadLayerShainMaster">
    <div class="flexbox-space-between">
        <div class="title-main">従業員マスタ（応援交通費）変更履歴詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerShainMaster" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShainTrafficCostDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShainTrafficCostDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShainMaster', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerShainMaster">
        <div class="base-color-border layer-header">
            <table>
                <tr>
                    <td class="item-name" nowrap>従業員コード</td>
                    <td class="item-colon">：</td>
                    <td class="item" nowrap>
                        <span><?= h($requestData['displayShainCode']) ?></span>
                    </td>
                    <td class="item-name" nowrap>対象月度</td>
                    <td class="item-colon">：</td>
                    <td class="item" nowrap>
                        <span><?= h($requestData['targetGetsudo']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="item-name" nowrap>従業員氏名</td>
                    <td class="item-colon">：</td>
                    <td nowrap>
                        <span><?= h($requestData['shainName']) ?></span>
                    </td>
                </tr>
            </table>
        </div>
        <table id="detailTable_loadLayerShainTrafficCostDetail" class="criteria-table">
            <tr>
                <td colspan="2">
                </td>
                <td class="record-cell-kintai-time table-cell-center">
                    月度開始時設定
                </td>
                <?php $beforeUpdateDate = 'beforeUpdateDate'; ?>
                <?php foreach ($meisaiData as $row): ?>
                    <?php if ($beforeUpdateDate !== h($row['更新日付'])): ?>
                        <?php $beforeUpdateDate = h($row['更新日付']); ?>
                        <td class="record-cell-kintai-time table-cell-center">
                            <span><?= h($row['更新日付']) ?></span>
                        </td>
                    <?php endif; ?>
                <?php endforeach; ?>
                <td class="record-cell-kintai-time table-cell-center">
                    最新設定
                </td>
            </tr>
            <?php $existLog = false; ?>
            <?php $tempUpdateDate = ''; ?>
            <?php $className = 'record-cell-same'; ?>
            <?php for ($i1 = 0; $i1 < count($trafficCostData); $i1++): ?>
                <?php
                    if ($trafficCostData[$i1]['応援交通費_最新設定'] !== $trafficCostData[$i1]['応援交通費_月度開始設定'] || $trafficCostData[$i1]['交通費支払元_最新設定'] !== $trafficCostData[$i1]['交通費支払元_月度開始設定']) {
                        $className = 'record-cell-different';
                    }
                    if ($meisaiData) {
                        $tempUpdateDate = $meisaiData[0]['更新日付'];
                    }
                    for ($i2 = 0; $i2 < count($meisaiData); $i2++) {
                        if ($meisaiData[$i2]['更新日付'] === $tempUpdateDate && $meisaiData[$i2]['応援先店舗CD'] === $trafficCostData[$i1]['応援先店舗CD_最新設定']) {
                            if ($trafficCostData[$i1]['応援交通費_最新設定'] !== $meisaiData[$i2]['応援交通費'] || $trafficCostData[$i1]['交通費支払元_最新設定'] !== $meisaiData[$i2]['交通費支払元']) {
                                $className = 'record-cell-different';
                                break;
                            }
                            $existLog = true;
                        } else {
                            if ($meisaiData[$i2]['更新日付'] !== $tempUpdateDate) {
                                $tempUpdateDate = $meisaiData[$i2]['更新日付'];
                                $i2 = $i2 - 1;
                                if (!$existLog) {
                                    if ($trafficCostData[$i1]['応援交通費_最新設定'] !== '') {
                                        $className = 'record-cell-different';
                                        break;
                                    }
                                }
                            } elseif ($i2 === count($meisaiData) - 1) {
                                if (!$existLog) {
                                    if ($trafficCostData[$i1]['応援交通費_最新設定'] !== '') {
                                        $className = 'record-cell-different';
                                        break;
                                    }
                                }
                                $existLog = false;
                            }
                        }
                    }
                ?>
                <tr>
                    <td class="record-cell-kintai-time" colspan="2">
                        <span><?= h($trafficCostData[$i1]['店舗名称_最新設定']) ?></span>
                    </td>
                    <td class="<?= h($className) ?>">
                        <span><?= h($trafficCostData[$i1]['交通費支払元_月度開始設定']) . h(($trafficCostData[$i1]['応援交通費_月度開始設定'] === '') ? '' : number_format((float)$trafficCostData[$i1]['応援交通費_月度開始設定'], 0)) ?></span>
                    </td>
                    <?php
                    if ($meisaiData) {
                        $tempUpdateDate = $meisaiData[0]['更新日付'];
                    }
                    $existLog = false;
                    ?>
                    <?php for ($i2 = 0; $i2 < count($meisaiData); $i2++): ?>
                        <?php /*更新日付と店舗が一致した場合、項目を出力*/ ?>
                        <?php if ($meisaiData[$i2]['更新日付'] === $tempUpdateDate && $meisaiData[$i2]['応援先店舗CD'] === $trafficCostData[$i1]['応援先店舗CD_最新設定']): ?>
                            <td class="<?= h($className) ?>">
                                <span><?= h($meisaiData[$i2]['交通費支払元']) . h(($meisaiData[$i2]['応援交通費'] === '') ? '' : number_format((float)$meisaiData[$i2]['応援交通費'], 0)) ?></span>
                            </td>
                            <?php  $existLog = true; ?>
                        <?php else: ?>
                            <?php if ($meisaiData[$i2]['更新日付'] !== $tempUpdateDate): ?>
                                <?php $tempUpdateDate = $meisaiData[$i2]['更新日付']; ?>
                                <?php $i2 = $i2 - 1; ?>
                                <?php if (!$existLog): ?>
                                    <td class="<?= h($className) ?>"></td>
                                <?php endif; ?>
                                <?php $existLog = false; ?>
                            <?php elseif ($i2 === count($meisaiData) -1): ?>
                                <?php if (!$existLog): ?>
                                    <td class="<?= h($className) ?>"></td>
                                <?php endif; ?>
                                <?php $existLog = false; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <td class="<?= h($className) ?>">
                        <span><?= h($trafficCostData[$i1]['交通費支払元_最新設定']) . h(($trafficCostData[$i1]['応援交通費_最新設定'] === '') ? '' : number_format((float)$trafficCostData[$i1]['応援交通費_最新設定'], 0)) ?></span>
                    </td>
                </tr>
            <?php endfor; ?>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerShainTrafficCostDetail', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('resultMessage_loadLayerShainTrafficCostDetail', ['val' => h($resultMessage)]); ?>