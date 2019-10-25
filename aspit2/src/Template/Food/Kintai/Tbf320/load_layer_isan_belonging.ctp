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
 */
?>

<div id="layerContainer_loadLayerIsanBelonging">
    <div class="flexbox-space-between">
        <div class="title-main">所属変更詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerIsanBelonging" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerIsanBelonging" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerIsanBelonging" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerIsanBelonging', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerIsanBelonging">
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
        <table id="detailTable_loadLayerIsanBelonging" class="detail-table">
            <thead>
                <tr>
                    <td rowspan="2">日付</td>
                    <td rowspan="2">曜日</td>
                    <td rowspan="2">勤務<br>区分</td>
                    <td colspan="2">現所属</td>
                    <td colspan="2">再計算所属</td>
                </tr>
                <tr>
                    <td>店舗</td>
                    <td>部署</td>
                    <td>店舗</td>
                    <td>部署</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($isanMeisaiData as $row): ?>
                    <tr>
                        <td class="<?= h($row['表示用曜日クラス名']) ?>">
                            <span><?= h($row['年月日']) ?></span>
                        </td>
                        <td class="<?= h($row['表示用曜日クラス名']) ?>">
                            <span><?= h(mb_substr($row['曜日'], 0, 1)) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['勤務区分']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['現店舗名称']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['現部署名称']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['再計算店舗名称']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['再計算部署名称']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerIsanBelonging" value="<?= h($resultCode) ?>"/>
