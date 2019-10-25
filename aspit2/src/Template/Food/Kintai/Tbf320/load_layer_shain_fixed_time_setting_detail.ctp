<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $shainFixedTimeSettingData
 * @var array         $meisaiData
 * @var array         $requestData
 * @var array         $className
 * @var string        $resultMessage
 */
?>

<div id="layerContainer_loadLayerShainMaster">
    <div class="flexbox-space-between">
        <div class="title-main">従業員マスタ（所定時間所定日数設定）変更履歴詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerShainMaster" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShainFixedTimeSettingDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShainFixedTimeSettingDetail" class="notice-message"></span>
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
        <table id="detailTable_loadLayerShainFixedTimeSettingDetail" class="criteria-table">
            <tr>
                <td>
                </td>
                <td class="record-cell-kintai-time table-cell-center">
                    月度開始時設定
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="record-cell-kintai-time table-cell-center">
                        <span><?= h($row['更新日付']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="record-cell-kintai-time table-cell-center">
                    最新設定
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    月所定時間
                </td>
                <td class="<?= h($className['月所定時間']) ?>">
                    <span><?= h($shainFixedTimeSettingData['old']['月所定時間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['月所定時間']) ?>">
                        <span><?= h($row['月所定時間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['月所定時間']) ?>">
                    <span><?= h($shainFixedTimeSettingData['new']['月所定時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    月所定日数
                </td>
                <td class="<?= h($className['月所定日数']) ?>">
                    <span><?= h($shainFixedTimeSettingData['old']['月所定日数']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['月所定日数']) ?>">
                        <span><?= h($row['月所定日数']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['月所定日数']) ?>">
                    <span><?= h($shainFixedTimeSettingData['new']['月所定日数']) ?></span>
                </td>
            </tr>
        </table>
    </div>
        <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($requestData['kigyoCode'])]); ?>
        <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($requestData['ownerKigyoCode'])]); ?>
        <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($requestData['tenpoCode'])]); ?>
        <?= $this->AspitFood->hidden('shainCode', ['val' => h($requestData['shainCode'])]); ?>
        <?= $this->AspitFood->hidden('shainName', ['val' => h($requestData['shainName'])]); ?>
        <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($requestData['targetGetsudo'])]); ?>
        <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($requestData['getsudoDateFrom'])]); ?>
        <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($requestData['getsudoDateTo'])]); ?>
        <?= $this->AspitFood->hidden('fcMode', ['val' => h($requestData['fcMode'])]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerShainFixedTimeSettingDetail', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('resultMessage_loadLayerShainFixedTimeSettingDetail', ['val' => h($resultMessage)]); ?>