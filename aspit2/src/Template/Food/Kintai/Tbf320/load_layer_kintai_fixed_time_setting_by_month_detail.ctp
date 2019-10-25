<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $fcTenpoSetting
 * @var array         $kintaiFixedTimeSettingDataByMonth
 * @var array         $meisaiData
 * @var array         $className
 * @var string        $resultMessage
 */
?>

<div id="layerContainer_loadLayerKintaiMaster">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiMaster" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiFixedTimeSettingByMonthDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiFixedTimeSettingByMonthDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerKintaiMaster', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerKintaiMaster">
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
        <table id="detailTable_loadLayerKintaiFixedTimeSettingByMonthDetail" class="criteria-table">
            <tr>
                <td colspan="2">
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
                <td colspan="2" class="record-cell-kintai-time">
                    月所定時間
                </td>
                <td class="<?= h($className['月所定時間']) ?>">
                    <span><?= h($kintaiFixedTimeSettingDataByMonth['old']['月所定時間']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['月所定時間']) ?>">
                        <span><?= h($row['月所定時間']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['月所定時間']) ?>">
                    <span><?= h($kintaiFixedTimeSettingDataByMonth['new']['月所定時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    月所定日数
                </td>
                <td class="<?= h($className['月所定日数']) ?>">
                    <span><?= h($kintaiFixedTimeSettingDataByMonth['old']['月所定日数']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['月所定日数']) ?>">
                        <span><?= h($row['月所定日数']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['月所定日数']) ?>">
                    <span><?= h($kintaiFixedTimeSettingDataByMonth['new']['月所定日数']) ?></span>
                </td>
            </tr>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerKintaiFixedTimeSettingByMonthDetail', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('resultMessage_loadLayerKintaiFixedTimeSettingByMonthDetail', ['val' => h($resultMessage)]); ?>
