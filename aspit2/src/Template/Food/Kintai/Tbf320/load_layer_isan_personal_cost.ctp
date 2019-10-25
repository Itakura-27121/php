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
 * @var float         $personalCostTotal
 * @var float         $recalculatePersonalCostTotal
 * @var float         $differenceTotal
 */
?>

<div id="layerContainer_loadLayerIsanPersonalCost">
    <div class="flexbox-space-between">
        <div class="title-main">人件費違算詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerIsanPersonalCost" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerIsanPersonalCost" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerIsanPersonalCost" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerIsanPersonalCost', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerIsanPersonalCost">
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
        <div class="flexbox-space-between">
            <div>
                <table id="detailTable_loadLayerIsanPersonalCost" class="detail-table">
                    <thead>
                    <tr>
                        <td class="meisai-header" colspan="3">合計</td>
                        <td class="meisai-total"><?= h(number_format($personalCostTotal, 0)) ?></td>
                        <?php if ($requestData['recalculateEndFlag']): ?>
                            <td class="meisai-total"><?= h(number_format($recalculatePersonalCostTotal, 0)) ?></td>
                            <td class="meisai-total <?= h((($differenceTotal < 0) ? 'negative-number' : '')) ?>"><?= h(number_format($differenceTotal, 0)) ?></td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="meisai-header">日付</td>
                        <td class="meisai-header">曜日</td>
                        <td class="meisai-header">勤務<br>区分</td>
                        <td class="meisai-header">現人件費</td>
                        <?php if ($requestData['recalculateEndFlag']): ?>
                            <td class="meisai-header">再計算<br>人件費</td>
                            <td class="meisai-header">差額</td>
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
                            <td>
                                <span><?= h(number_format($isanMeisaiData[$i]['人件費'], 0)) ?></span>
                            </td>
                            <?php if ($requestData['recalculateEndFlag']): ?>
                                <td>
                                    <span><?= h(number_format($recalculateMeisaiData[$i]['再計算人件費'], 0)) ?></span>
                                </td>
                                <?php $difference = ((float)$recalculateMeisaiData[$i]['再計算人件費'] - (float)$isanMeisaiData[$i]['人件費']); ?>
                                <td class="<?= h((($difference < 0) ? 'negative-number' : '')) ?>">
                                    <span><?= h(number_format($difference, 0)) ?></span>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                    <thead>
                    <tr>
                        <td class="meisai-header" colspan="3">合計</td>
                        <td class="meisai-total"><?= h(number_format($personalCostTotal, 0)) ?></td>
                        <?php if ($requestData['recalculateEndFlag']): ?>
                            <td class="meisai-total"><?= h(number_format($recalculatePersonalCostTotal, 0)) ?></td>
                            <td class="meisai-total <?= h((($differenceTotal < 0) ? 'negative-number' : '')) ?>"><?= h(number_format($differenceTotal, 0)) ?></td>
                        <?php endif; ?>
                    </tr>
                    </thead>
                </table>
            </div>
            <div>
                <?php if (!$requestData['recalculateEndFlag']): ?>
                    <div id="waitIconPersonalCost">
                        <?= $this->AspitFood->loadingWaitIcon() ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerIsanPersonalCost" value="<?= h($resultCode) ?>"/>
