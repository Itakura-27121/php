<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $isanMeisaiData
 * @var array         $recalculateMeisaiData
 * @var float         $trafficCostTotal
 * @var float         $ouenTrafficCostTotal
 * @var float         $recalculateTrafficCostTotal
 * @var float         $recalculateOuenTrafficCostTotal
 * @var float         $differenceTotal
 */
?>

<div id="layerContainer_loadLayerIsanTrafficCost">
    <div class="flexbox-space-between">
        <div class="title-main">交通費違算詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerIsanTrafficCost" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerIsanTrafficCost" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerIsanTrafficCost" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerIsanTrafficCost', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerIsanTrafficCost">
        <div class="base-color-border layer-header">
            <table>
                <tr>
                    <td class="item-name" nowrap>従業員コード</td>
                    <td class="item-colon">：</td>
                    <td class="item" nowrap>
                        <span><?= h($requestData['displayShainCode']) ?></span>
                    </td>
                    <td class="item-name" nowrap>従業員区分</td>
                    <td class="item-colon">：</td>
                    <td class="item" nowrap>
                        <span><?= h($requestData['shainKubun']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="item-name" nowrap>従業員氏名</td>
                    <td class="item-colon">：</td>
                    <td nowrap>
                        <span><?= h($requestData['shainName']) ?></span>
                    </td>
                    <td class="item-name" nowrap>給与区分</td>
                    <td class="item-colon">：</td>
                    <td nowrap>
                        <span><?= h($requestData['salaryKubun']) ?></span>
                    </td>
                </tr>
            </table>
        </div>
        <table>
            <tr>
                <td class="input-traffic-cost"></td>
                <td>入力交通費あり</td>
            </tr>
        </table>
        <div class="flexbox-space-between">
            <div>
                <table id="detailTable_loadLayerIsanTrafficCost" class="detail-table">
                    <thead>
                    <tr>
                        <td class="meisai-header" colspan="3">合計</td>
                        <td class="meisai-total"><?= h(number_format($trafficCostTotal, 0)) ?></td>
                        <td class="meisai-total"><?= h(number_format($ouenTrafficCostTotal, 0)) ?></td>
                        <?php if ($requestData['recalculateEndFlag']): ?>
                            <td class="meisai-total"><?= h(number_format($recalculateTrafficCostTotal, 0)) ?></td>
                            <td class="meisai-total"><?= h(number_format($recalculateOuenTrafficCostTotal, 0)) ?></td>
                            <td class="meisai-total <?= h((($differenceTotal < 0) ? 'negative-number' : '')) ?>"><?= h(number_format($differenceTotal, 0)) ?></td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="meisai-header" rowspan="2">日付</td>
                        <td class="meisai-header" rowspan="2">曜日</td>
                        <td class="meisai-header" rowspan="2">勤務<br>区分</td>
                        <td class="meisai-header" colspan="2">現交通費</td>
                        <?php if ($requestData['recalculateEndFlag']): ?>
                            <td class="meisai-header" colspan="2">再計算交通費</td>
                            <td class="meisai-header" rowspan="2">差額</td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="meisai-header">自店</td>
                        <td class="meisai-header">応援</td>
                        <?php if ($requestData['recalculateEndFlag']): ?>
                            <td class="meisai-header">自店</td>
                            <td class="meisai-header">他店</td>
                        <?php endif; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php for ($i = 0; $i < count($isanMeisaiData); $i++): ?>
                        <tr>
                            <td class="<?= h($isanMeisaiData[$i]['表示用曜日クラス名']) ?>">
                                <span><?= h($isanMeisaiData[$i]['年月日']) ?></span>
                            </td>
                            <td class="<?= h($isanMeisaiData[$i]['表示用曜日クラス名']) ?>">
                                <span><?= h(mb_substr($isanMeisaiData[$i]['曜日'], 0, 1)) ?></span>
                            </td>
                            <td>
                                <span><?= h($isanMeisaiData[$i]['勤務区分']) ?></span>
                            </td>
                            <td class="<?= h($isanMeisaiData[$i]['交通費変更フラグ']) ?>">
                                <span><?= h(number_format($isanMeisaiData[$i]['現自店交通費'], 0)) ?></span>
                            </td>
                            <td class="<?= h($isanMeisaiData[$i]['他店入力交通費有無チェック']) ?>">
                                <span><?= h(number_format($isanMeisaiData[$i]['現応援交通費'], 0)) ?></span>
                            </td>
                            <?php if ($requestData['recalculateEndFlag']): ?>
                                <td>
                                    <span><?= h(number_format($recalculateMeisaiData[$i]['再計算交通費_自店'], 0)) ?></span>
                                </td>
                                <td>
                                    <span><?= h(number_format($recalculateMeisaiData[$i]['再計算交通費_他店'], 0)) ?></span>
                                </td>
                                <?php $difference = ((float)$recalculateMeisaiData[$i]['再計算交通費_自店']
                                    + (float)$recalculateMeisaiData[$i]['再計算交通費_他店']
                                    - (float)$isanMeisaiData[$i]['現自店交通費']
                                    - (float)$isanMeisaiData[$i]['現応援交通費']); ?>
                                <td class="<?= h((($difference < 0) ? 'negative-number' : '')) ?>">
                                    <span><?= h(number_format($difference, 0)) ?></span>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                    <thead>
                    <td class="meisai-header" colspan="3">合計</td>
                    <td class="meisai-total"><?= h(number_format($trafficCostTotal, 0)) ?></td>
                    <td class="meisai-total"><?= h(number_format($ouenTrafficCostTotal, 0)) ?></td>
                    <?php if ($requestData['recalculateEndFlag']): ?>
                        <td class="meisai-total"><?= h(number_format($recalculateTrafficCostTotal, 0)) ?></td>
                        <td class="meisai-total"><?= h(number_format($recalculateOuenTrafficCostTotal, 0)) ?></td>
                        <td class="meisai-total <?= h((($differenceTotal < 0) ? 'negative-number' : '')) ?>"><?= h(number_format($differenceTotal, 0)) ?></td>
                    <?php endif; ?>
                    </thead>
                </table>
            </div>
            <div>
                <?php if (!$requestData['recalculateEndFlag']): ?>
                    <div id="waitIconTrafficCost">
                        <?= $this->AspitFood->loadingWaitIcon() ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerIsanTrafficCost" value="<?= h($resultCode) ?>"/>
