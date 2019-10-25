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
 * @var array         $kintaiCountData
 * @var array         $meisaiData
 * @var array         $className
 * @var string        $resultMessage
 */
?>

<div id="layerContainer_loadLayerKintaiMaster">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠基本マスタ（カウント単価設定）変更履歴詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiMaster" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiCountTankaDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiCountTankaDetail" class="notice-message"></span>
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
        <table id="detailTable_loadLayerKintaiCountTankaDetail" class="criteria-table">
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
                    設定単位
                </td>
                <td class="<?= h($className['設定単位']) ?>">
                    <span><?= h($kintaiCountData['old']['設定単位']) ?></span>
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="<?= h($className['設定単位']) ?>">
                        <span><?= h($row['設定単位']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="<?= h($className['設定単位']) ?>">
                    <span><?= h($kintaiCountData['new']['設定単位']) ?></span>
                </td>
            </tr>
            <?php for ($i = 1; $i <= (int)$kintaiCountData['countUseNumber']; $i++): ?>
                <tr>
                    <td colspan="2" class="record-cell-kintai-time">
                        <span><?= h($kintaiCountData['new']['ｶｳﾝﾄ' . $i . '名称']) ?></span>
                    </td>
                    <td class="<?= h($className['ｶｳﾝﾄ' . $i . '単価']) ?>">
                        <?php if ($kintaiCountData['old']['ｶｳﾝﾄ' . $i . '単価'] !== ''): ?>
                            <span><?= h(number_format((float)$kintaiCountData['old']['ｶｳﾝﾄ' . $i . '単価'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className['ｶｳﾝﾄ' . $i . '単価']) ?>">
                            <?php if ($row['ｶｳﾝﾄ' . $i . '単価'] !== ''): ?>
                                <span><?= h(number_format((float)$row['ｶｳﾝﾄ' . $i . '単価'], 0)) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className['ｶｳﾝﾄ' . $i . '単価']) ?>">
                        <?php if ($kintaiCountData['new']['ｶｳﾝﾄ' . $i . '単価'] !== ''): ?>
                            <span><?= h(number_format((float)$kintaiCountData['new']['ｶｳﾝﾄ' . $i . '単価'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endfor; ?>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerKintaiCountTankaDetail', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('resultMessage_loadLayerKintaiCountTankaDetail', ['val' => h($resultMessage)]); ?>
