<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<div id="layerContainer_loadLayerCountSetting">
    <div class="flexbox-space-between">
        <div class="title-main">カウント設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerCountSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="settingTarget_loadLayerCountSetting">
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
    <div id="messageContainer_loadLayerCountSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerCountSetting" class="notice-message"></span>
        </div>
    </div>
    <div id="isanPersonalCost_loadLayerCountSetting" class="display-none">
        <div class="flexbox-center">
            <span class="font_red" style="text-align: center">
                <br><br>
人件費項目(交通費区分含む)、単価項目が変更されています。<br><br>

変更前に人件費に関わるメニューにて更新処理を行っている場合など、<br>
計算結果が異なってくる場合がありますので、<br>
必要に応じて「違算人件費チェック／再計算」で再計算処理を行ってください。<br>
            </span>
        </div>
        <div class="flexbox-center">
            <div id="toIsanPersonalCostButton_loadLayerCountSetting" class="clear-layer-criteria-button text-button">
                違算人件費チェック/再計算へ
            </div>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerCountSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerCountSetting">
            <table id="detailTable_loadLayerCountSetting" class="detail-table">
                <thead>
                <tr>
                    <td>Ｎｏ</td>
                    <td>名称<br>(全角５文字まで)</td>
                    <td>単価</td>
                    <td>計上区分</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="center-text">
                        1
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTankaName1_loadLayerCountSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['ｶｳﾝﾄ1名称']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTanka1_loadLayerCountSetting', 6, ['class' => 'numeric-8', 'value' => (int)$resultList['ｶｳﾝﾄ1単価'] !== 0 ? (int)$resultList['ｶｳﾝﾄ1単価'] : '']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('calculateMethodKubunCount1_loadLayerCountSetting', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $resultList['ｶｳﾝﾄ1計上区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        2
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTankaName2_loadLayerCountSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['ｶｳﾝﾄ2名称']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTanka2_loadLayerCountSetting', 6, ['class' => 'numeric-8', 'value' => (int)$resultList['ｶｳﾝﾄ2単価'] !== 0 ? (int)$resultList['ｶｳﾝﾄ2単価'] : '']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('calculateMethodKubunCount2_loadLayerCountSetting', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $resultList['ｶｳﾝﾄ2計上区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        3
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTankaName3_loadLayerCountSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['ｶｳﾝﾄ3名称']]); ?>
                    </td>
                    <td><?= $this->AspitFood->text('countTanka3_loadLayerCountSetting', 6, ['class' => 'numeric-8', 'value' => (int)$resultList['ｶｳﾝﾄ3単価'] !== 0 ? (int)$resultList['ｶｳﾝﾄ3単価'] : '']); ?>

                    </td>
                    <td>
                        <?= $this->AspitFood->radio('calculateMethodKubunCount3_loadLayerCountSetting', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $resultList['ｶｳﾝﾄ3計上区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        4
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTankaName4_loadLayerCountSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['ｶｳﾝﾄ4名称']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTanka4_loadLayerCountSetting', 6, ['class' => 'numeric-8', 'value' => (int)$resultList['ｶｳﾝﾄ4単価'] !== 0 ? (int)$resultList['ｶｳﾝﾄ4単価'] : '']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('calculateMethodKubunCount4_loadLayerCountSetting', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $resultList['ｶｳﾝﾄ4計上区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="center-text">
                        5
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTankaName5_loadLayerCountSetting', 10, ['class' => 'search-layer-criteria-name width-150px', 'value' => $resultList['ｶｳﾝﾄ5名称']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('countTanka5_loadLayerCountSetting', 6, ['class' => 'numeric-8', 'value' => (int)$resultList['ｶｳﾝﾄ5単価'] !== 0 ? (int)$resultList['ｶｳﾝﾄ5単価'] : '']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('calculateMethodKubunCount5_loadLayerCountSetting', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $resultList['ｶｳﾝﾄ5計上区分']]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <br>
            <div>
                <span class="font_red">
                    ※タイムレコーダーに表示されるカウントは、
                    <br>「使用個数」に影響されず常に３個表示されます。
                    <br>（No.1～3を表示）
                </span>
            </div>
            <div class="flexbox-flex-end">
                <?php if($resultList['ｶｳﾝﾄ設定ﾌﾗｸﾞ'] === '1'){?>
                <div class="text-button command-important command-button" id="delete_loadLayerCountSetting">
                    削除
                </div>
                <?php }?>
                <div class="text-button command-important command-button" id="action_loadLayerCountSetting">
                    保存
                </div>
            </div>
        </div>
        <input type="hidden" id="tenpoCode_loadLayerCountSetting" value="<?= h($resultList['店舗CD']) ?>"/>
        <input type="hidden" id="gyotaiCode_loadLayerCountSetting" value="<?= h($resultList['業態CD']) ?>"/>
        <?= $this->AspitFood->hidden('countUsingCount_loadLayerCountSetting', ['value' => $resultList['カウント使用数']]) ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadLayerCountSetting" value="<?= h($resultCode) ?>"/>
