<?php
//インポート
use App\Controller\Food\Master\Item\Tmf870Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(基本)」の締時間設定レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $targetInfo
 * @var array         $parentData
 * @var array         $singleData
 * @var array         $shimeTimeList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

//表示情報：通常受注の場合True
$isNormalJuchu = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;
?>

<div id="layerContainer_loadLayerShimeTime">
    <div class="flexbox-space-between">
        <div class="title-main"><?= h($isNormalJuchu ? '受注締時間設定' : '即受け追加受注締時間設定') ?></div>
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
                        <td><?= h($targetInfo['企業名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">営業所名</td>
                        <td><?= h($targetInfo['営業所名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">店舗名</td>
                        <td><?= h($targetInfo['店舗名']) ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">配送パターン名</td>
                        <td><?= h($targetInfo['配送パターン名']) ?></td>
                    </tr>
                    </tbody>
                </table>
                <?= $this->Html->image('Food/tmf870/System.jpg', ['id' => 'img_haisouShimeTimeSystem']) . PHP_EOL; ?>
            </div>
            <?php if (!empty($parentData)): ?>
                <table id="parentDetailTable_loadLayerShimeTime" class="haisou-shime-time-table detail-table">
                    <thead>
                    <tr>
                        <td class="header" colspan="8"><?= h("■{$targetInfo['上位名称']}　設定") ?></td>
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
                        <td class="label description">
                            締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <td class="weekday"><?= h($parentData["締時間表示$i"]) ?></td>
                        <?php endfor; ?>
                    </tr>
                    </tbody>
                </table>
                <div id="parentCopyContainer_loadLayerShimeTime" class="flexbox-space-between">
                    <?php if ($requestData['isModifyButton']): ?>
                        <div class="parent-copy-notice">
                            ※個別設定を登録します。設定の入力を行い『更新』ボタンにて登録を行って下さい。<br>
                            上位の<?= h($targetInfo['上位名称']) ?>の設定に準拠する場合は、『個別設定削除』ボタンを押下して下さい。<br>
                            以下の設定情報を元に設定の複写を行う場合は、『複写』ボタンを押下して下さい。
                        </div>
                    <?php else: ?>
                        <div id="actionCopyParent_loadLayerShimeTime" class="parent-copy-button text-button">
                            <span><?= h($targetInfo['上位名称']) ?></span>
                            <span>の設定情報を下の個別設定に反映させます</span>
                        </div>
                        <div class="parent-copy-notice">
                            ※個別の設定を行う場合は、以下表の設定項目を入力し、更新ボタンをクリックして下さい。<br>
                            上表の設定を参考に入力を行う場合は、左のボタンをクリックし、設定を反映した後に変更入力を行ってください。
                        </div>
                        <?php /* ▼ 上位設定反映ボタン押下時に使う情報 ▼ */ ?>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <input type="hidden" id="parentShimeTime_<?= h($i) ?>" value="<?= h($parentData["締時間$i"]) ?>"/>
                        <?php endfor; ?>
                        <?php /* ▲ 上位設定反映ボタン押下時に使う情報 ▲ */ ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="flexbox-space-between">
                <table id="sourceDetailTable_loadLayerShimeTime" class="detail-table">
                    <thead>
                    <tr>
                        <td class="description">
                            締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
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
                    <td class="label description">
                        締時間
                        <input type="hidden" class="id" value="description_shimeTime">
                    </td>
                    <?php for ($i = 1; $i <= 7; $i++): ?>
                        <td class="weekday">
                            <?= $this->AspitFood->select("shimeTime_$i", $shimeTimeList, ['val' => $singleData["締時間$i"], 'class' => 'width-full']); ?>
                        </td>
                    <?php endfor; ?>
                </tr>
                </tbody>
            </table>
            <div class="layer-bottom-container flexbox-flex-end">
                <?php if ($requestData['isModifyButton']): ?>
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
        <?php /* ▼ 明細画面からの引継ぎ情報（ load_layer_haisou.ctp と同じであること） ▼ */ ?>
        <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
        <input type="hidden" name="rowNumber" value="<?= h($requestData['rowNumber']) ?>"/>
        <input type="hidden" name="juchuType" value="<?= h($requestData['juchuType']) ?>"/>
        <input type="hidden" name="shiiresakiCode" value="<?= h($targetInfo['仕入先CD']) ?>"/>
        <input type="hidden" name="kigyoCode" value="<?= h($targetInfo['企業CD']) ?>"/>
        <input type="hidden" name="eigyoshoCode" value="<?= h($targetInfo['営業所CD']) ?>"/>
        <input type="hidden" name="tenpoCode" value="<?= h($targetInfo['店舗CD']) ?>"/>
        <input type="hidden" name="haisouPatternCode" value="<?= h($targetInfo['配送パターンCD']) ?>"/>
        <input type="hidden" name="targetName" value="<?= h($targetInfo['名称']) ?>"/>
        <?php /* ▲ 明細画面からの引継ぎ情報 ▲ */ ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerShimeTime" value="<?= h($resultCode) ?>"/>
