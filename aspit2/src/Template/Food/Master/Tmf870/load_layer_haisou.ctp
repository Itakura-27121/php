<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(基本)」の配送設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $targetInfoData
 * @var array         $parentData
 * @var array         $rowData
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerHaisou">
    <div class="flexbox-space-between">
        <div class="title-main"><?= h($requestData['isNormal'] ? '配送設定' : '即受け追加受注設定') ?></div>
        <div>
            <div id="actionCloseLayer_loadLayerHaisou" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerHaisou" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerHaisou" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerHaisou', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerHaisou">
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
            <table id="parentDetailTable_loadLayerHaisou" class="haisou-shime-time-table detail-table">
                <thead>
                <tr>
                    <td class="header" colspan="8"><?= h("■{$parentData['上位名称']}　設定") ?></td>
                </tr>
                <tr>
                    <td class="header">納品曜日</td>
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
                    <td class="label">リードタイム</td>
                    <td class="weekday"><?= h($parentData['受注日1']) ?></td>
                    <td class="weekday"><?= h($parentData['受注日2']) ?></td>
                    <td class="weekday"><?= h($parentData['受注日3']) ?></td>
                    <td class="weekday"><?= h($parentData['受注日4']) ?></td>
                    <td class="weekday"><?= h($parentData['受注日5']) ?></td>
                    <td class="weekday"><?= h($parentData['受注日6']) ?></td>
                    <td class="weekday"><?= h($parentData['受注日7']) ?></td>
                </tr>
                <tr>
                    <td class="label">受注曜日・締時間</td>
                    <td class="weekday"><?= h($parentData['締時間1']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間2']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間3']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間4']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間5']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間6']) ?></td>
                    <td class="weekday"><?= h($parentData['締時間7']) ?></td>
                </tr>
                <tr>
                    <td class="label">ピッキング日（曜日）</td>
                    <td class="weekday"><?= h($parentData['ピッキング日1']) ?></td>
                    <td class="weekday"><?= h($parentData['ピッキング日2']) ?></td>
                    <td class="weekday"><?= h($parentData['ピッキング日3']) ?></td>
                    <td class="weekday"><?= h($parentData['ピッキング日4']) ?></td>
                    <td class="weekday"><?= h($parentData['ピッキング日5']) ?></td>
                    <td class="weekday"><?= h($parentData['ピッキング日6']) ?></td>
                    <td class="weekday"><?= h($parentData['ピッキング日7']) ?></td>
                </tr>
                <?php if ($requestData['isNormal']): ?>
                    <tr>
                        <td class="label">特殊休日設定</td>
                        <td colspan="7"><?= h($parentData['配送休日'] ? "{$parentData['配送休日']}　が休日設定となります。" : '') ?></td>
                    </tr>
                    <tr>
                        <td class="label">祝祭日休業設定</td>
                        <td><?= h($parentData['祝祭日休業区分']) ?></td>
                        <td class="dummy" colspan="6"></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
            <div id="parentCopyContainer_loadLayerHaisou" class="flexbox-space-between">
                <?php if ($requestData['isModify']): ?>
                    <div class="parent-copy-notice">
                        ※個別設定を登録します。設定の入力を行い『更新』ボタンにて登録を行って下さい。<br>
                        上位の<?= h($parentData['上位名称']) ?>の設定に準拠する場合は、『個別設定削除』ボタンを押下して下さい。<br>
                        以下の設定情報を元に設定の複写を行う場合は、『複写』ボタンを押下して下さい。
                    </div>
                <?php else: ?>
                    <div id="actionCopyParent_loadLayerHaisou" class="parent-copy-button text-button">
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
                <table id="sourceDetailTable_loadLayerHaisou" class="detail-table">
                    <thead>
                    <tr>
                        <td>リードタイム</td>
                        <td>ピッキング日</td>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <?= $this->AspitFood->select('leadTimeSource', $leadTimeList[0], ['class' => 'width-full']); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('pickingSource', $pickingList[0], ['class' => 'width-full']); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <div id="actionCopyAll_loadLayerHaisou" class="all-copy-button text-button">
                    一括反映
                </div>
                <div id="actionReset_loadLayerHaisou" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="detailTable_loadLayerHaisou" class="haisou-shime-time-table detail-table">
                <thead>
                <tr>
                    <td class="header" colspan="2">納品曜日</td>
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
                    <td class="label" colspan="2">リードタイム受注曜日</td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime1', $leadTimeList[1], ['val' => $rowData['受注日1'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime2', $leadTimeList[2], ['val' => $rowData['受注日2'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime3', $leadTimeList[3], ['val' => $rowData['受注日3'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime4', $leadTimeList[4], ['val' => $rowData['受注日4'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime5', $leadTimeList[5], ['val' => $rowData['受注日5'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime6', $leadTimeList[6], ['val' => $rowData['受注日6'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('leadTime7', $leadTimeList[7], ['val' => $rowData['受注日7'], 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="label" colspan="2">締時間</td>
                    <td class="weekday"><?= h($rowData['締時間1']) ?></td>
                    <td class="weekday"><?= h($rowData['締時間2']) ?></td>
                    <td class="weekday"><?= h($rowData['締時間3']) ?></td>
                    <td class="weekday"><?= h($rowData['締時間4']) ?></td>
                    <td class="weekday"><?= h($rowData['締時間5']) ?></td>
                    <td class="weekday"><?= h($rowData['締時間6']) ?></td>
                    <td class="weekday"><?= h($rowData['締時間7']) ?></td>
                </tr>
                <tr>
                    <td class="label" colspan="2">ピッキング日（曜日）</td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking1', $pickingList[1], ['val' => $rowData['ピッキング日1'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking2', $pickingList[2], ['val' => $rowData['ピッキング日2'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking3', $pickingList[3], ['val' => $rowData['ピッキング日3'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking4', $pickingList[4], ['val' => $rowData['ピッキング日4'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking5', $pickingList[5], ['val' => $rowData['ピッキング日5'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking6', $pickingList[6], ['val' => $rowData['ピッキング日6'], 'class' => 'width-full']); ?>
                    </td>
                    <td class="weekday">
                        <?= $this->AspitFood->select('picking7', $pickingList[7], ['val' => $rowData['ピッキング日7'], 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <?php if ($requestData['isNormal']): ?>
                    <?php foreach ($rowData['配送休日リスト'] as $key => $row): ?>
                        <tr>
                            <?php if ($row['第Ｎ曜日'] === '1'): ?>
                                <td class="label" rowspan="<?= h(count($rowData['配送休日リスト'])) ?>">特殊休日設定</td>
                            <?php endif; ?>
                            <td class="weekday-label"><?= h($row['第Ｎ曜日名']) ?></td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}1", ['checked' => $row['配送休日1']]); ?>
                            </td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}2", ['checked' => $row['配送休日2']]); ?>
                            </td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}3", ['checked' => $row['配送休日3']]); ?>
                            </td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}4", ['checked' => $row['配送休日4']]); ?>
                            </td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}5", ['checked' => $row['配送休日5']]); ?>
                            </td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}6", ['checked' => $row['配送休日6']]); ?>
                            </td>
                            <td class="weekday">
                                <?= $this->AspitFood->checkbox("holiday{$row['第Ｎ曜日']}7", ['checked' => $row['配送休日7']]); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="label description" colspan="2">
                            祝祭日休業設定
                            <input type="hidden" class="id" value="description_publicHolidays">
                        </td>
                        <td>
                            <?= $this->AspitFood->radio('publicHolidays', ['1' => '通常', '2' => '休日'], ['val' => $rowData['祝祭日休業区分']]); ?>
                        </td>
                        <td class="dummy" colspan="6"></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
            <div class="layer-bottom-container flexbox-flex-end">
                <?php if ($requestData['isModify']): ?>
                    <div id="actionCopy_loadLayerHaisou" class="text-button command-button">
                        複写
                    </div>
                    <div id="actionDelete_loadLayerHaisou" class="text-button command-important command-button">
                        個別設定削除
                    </div>
                <?php endif; ?>
                <div id="actionUpdate_loadLayerHaisou" class="text-button command-important command-button">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerHaisou" value="<?= h($resultCode) ?>"/>
