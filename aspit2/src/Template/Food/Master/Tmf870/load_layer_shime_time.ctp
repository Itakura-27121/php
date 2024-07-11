<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(基本)」の締時間設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $targetInfoData
 * @var array         $parentData
 * @var array         $rowData
 * @var array         $shimeTimeList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerShimeTime">
    <div class="flexbox-space-between">
        <div class="title-main"><?= h($requestData['isNormal'] ? '受注締時間設定' : '即受け追加受注締時間設定') ?></div>
        <div>
            <div id="actionCloseLayer_loadLayerShimeTime" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShimeTime" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShimeTime" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShimeTime', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerShimeTime">
            <div class="flexbox-space-between">
                <table class="target-info-table criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label">企業名</td>
                        <td><?= h($targetInfoData['企業名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">営業所名</td>
                        <td><?= h($targetInfoData['営業所名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">店舗名</td>
                        <td><?= h($targetInfoData['店舗名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">配送パターン名</td>
                        <td><?= h($targetInfoData['配送パターン名']) ?></td>
                    </tr>
                    </tbody>
                </table>
                <?= $this->Html->image('Food/tmf870/System.jpg', ['id' => 'img_haisouShimeTimeSystem']) . PHP_EOL; ?>
            </div>
            <table id="parentDetailTable_loadLayerShimeTime" class="haisou-shime-time-table detail-table">
                <thead>
                <tr>
                    <td class="header" colspan="8"><?= h("■{$parentData['上位名称']}　設定") ?></td>
                </tr>
                <tr>
                    <td class="header">受注曜日</td>
                    <td class="weekday sunday">日</td>
                    <td class="weekday">月</td>
                    <td class="weekday">火</td>
                    <td class="weekday">水</td>
                    <td class="weekday">木</td>
                    <td class="weekday">金</td>
                    <td class="weekday saturday">土</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="label">締時間</td>
                    <td class="weekday"><?= h($parentData['締時間1']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間2']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間3']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間4']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間5']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間6']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間7']) ?></td>
                </tr>
                </tbody>
            </table>
            <div id="parentCopyContainer_loadLayerShimeTime" class="flexbox-space-between">
                <?php if ($requestData['isModify']): ?>
                    <div class="parent-copy-notice">
                        ※個別設定を登録します。設定の入力を行い『更新』ボタンにて登録を行って下さい。<br>
                        上位の<?= h($parentData['上位名称']) ?>の設定に準拠する場合は、『個別設定削除』ボタンを押下して下さい。<br>
                        以下の設定情報を元に設定の複写を行う場合は、『複写』ボタンを押下して下さい。
                    </div>
                <?php else: ?>
                    <div id="actionCopyParent_loadLayerShimeTime" class="parent-copy-button text-button">
                        <span><?= h($parentData['上位名称']) ?></span>
                        <span>の設定情報を下の個別設定に反映させます</span>
                    </div>
                    <div class="parent-copy-notice">
                        ※個別の設定を行う場合は、以下表の設定項目を入力し、更新ボタンをクリックして下さい。<br>
                        上表の設定を参考に入力を行う場合は、左のボタンをクリックし、設定を反映した後に変更入力を行ってください。
                    </div>
                <?php endif; ?>
            </div>
            <div class="flexbox-space-between">
                <table id="sourceDetailTable_loadLayerShimeTime" class="detail-table">
                    <thead>
                    <tr>
                        <td>締時間</td>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <?= $this->AspitFood->select('shimeTimeSource', $shimeTimeList, ['class' => 'width-full']); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <div id="actionCopyAll_loadLayerShimeTime" class="all-copy-button text-button">
                    一括反映
                </div>
                <div id="actionReset_loadLayerShimeTime" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="detailTable_loadLayerShimeTime" class="haisou-shime-time-table detail-table">
                <thead>
                <tr>
                    <td class="header">受注曜日</td>
                    <td class="weekday sunday">日</td>
                    <td class="weekday">月</td>
                    <td class="weekday">火</td>
                    <td class="weekday">水</td>
                    <td class="weekday">木</td>
                    <td class="weekday">金</td>
                    <td class="weekday saturday">土</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="label">締時間</td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime1', $shimeTimeList, ['val' => $rowData['締時間1'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime2', $shimeTimeList, ['val' => $rowData['締時間2'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime3', $shimeTimeList, ['val' => $rowData['締時間3'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime4', $shimeTimeList, ['val' => $rowData['締時間4'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime5', $shimeTimeList, ['val' => $rowData['締時間5'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime6', $shimeTimeList, ['val' => $rowData['締時間6'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('shimeTime7', $shimeTimeList, ['val' => $rowData['締時間7'], 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="layer-bottom-container flexbox-flex-end">
                <?php if ($requestData['isModify']): ?>
                    <div id="actionCopy_loadLayerShimeTime" class="text-button command-button">
                        複写
                    </div>
                    <div id="actionDelete_loadLayerShimeTime" class="text-button command-important command-button">
                        個別設定削除
                    </div>
                <?php endif; ?>
                <div id="actionUpdate_loadLayerShimeTime" class="text-button command-important command-button">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerShimeTime" value="<?= h($resultCode) ?>"/>
