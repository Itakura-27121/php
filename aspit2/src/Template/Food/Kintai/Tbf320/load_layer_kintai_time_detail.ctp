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
 * @var array         $kintaiTimeData
 * @var array         $meisaiData
 * @var array         $className
 * @var array         $applyKubunList
 * @var string        $resultMessage
 */
?>

<div id="layerContainer_loadLayerKintaiMaster">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠基本マスタ（時間帯設定）変更履歴詳細</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiMaster" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiTimeDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiTimeDetail" class="notice-message"></span>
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
        <table id="detailTable_loadLayerKintaiTimeDetail" class="criteria-table">
            <tr>
                <td colspan="2">
                </td>
                <td class="record-cell-kintai-time table-cell-center">
                    月度開始時設定
                </td>
                <?php foreach ($meisaiData as $row): ?>
                    <td class="record-cell-kintai-time table-cell-center">
                        <span><?= h($row[0]['更新日付']) ?></span>
                    </td>
                <?php endforeach; ?>
                <td class="record-cell-kintai-time table-cell-center">
                    最新設定
                </td>
            </tr>
            <?php foreach ($applyKubunList as $applyKubun): ?>
                <tr>
                    <td class="record-cell-kintai-time" rowspan="<?= ($applyKubun === '0') ? '17' : '18' ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <?= h($kintaiTimeData['new'][$applyKubun]['適用区分略称']) ?>
                        <?php else: ?>
                            <?= h($kintaiTimeData['old'][$applyKubun]['適用区分略称']) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($applyKubun !== '0'): ?>
                    <tr>
                        <td class="record-cell-kintai-time">
                            適用対象期間
                        </td>
                        <td class="<?= h($className[$applyKubun]['適用対象期間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= $kintaiTimeData['old'][$applyKubun]['適用対象期間'] ?></span>
                            <?php endif; ?>
                        </td>
                        <?php foreach ($meisaiData as $row): ?>
                            <td class="<?= h($className[$applyKubun]['適用対象期間']) ?>">
                                <?php if (array_key_exists($applyKubun, $row)): ?>
                                    <span><?= $row[$applyKubun]['適用対象期間'] ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="<?= h($className[$applyKubun]['適用対象期間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= $kintaiTimeData['new'][$applyKubun]['適用対象期間'] ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="record-cell-kintai-time">
                        優先順位
                    </td>
                    <td class="<?= h($className[$applyKubun]['優先順位']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['優先順位']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['優先順位']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['優先順位']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['優先順位']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['優先順位']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価1開始時間
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価1開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価1開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価1開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価1開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価1開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価1開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価2開始時間
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価2開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価2開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価2開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価2開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価2開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価2開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価3開始時間
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価3開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価3開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価3開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価3開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価3開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価3開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価4開始時間
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価4開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価4開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価4開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価4開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価4開始時間']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価4開始時間']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価1UP設定
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価1UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価1UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価1UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価1UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価1UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価1UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価2UP設定
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価2UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価2UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価2UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価2UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価2UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価2UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価3UP設定
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価3UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価3UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価3UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価3UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価3UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価3UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        単価4UP設定
                    </td>
                    <td class="<?= h($className[$applyKubun]['単価4UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['単価4UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['単価4UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['単価4UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['単価4UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['単価4UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        深夜区分1
                    </td>
                    <td class="<?= h($className[$applyKubun]['深夜区分1']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分1']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['深夜区分1']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['深夜区分1']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['深夜区分1']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分1']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        深夜区分2
                    </td>
                    <td class="<?= h($className[$applyKubun]['深夜区分2']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分2']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['深夜区分2']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['深夜区分2']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['深夜区分2']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分2']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        深夜区分3
                    </td>
                    <td class="<?= h($className[$applyKubun]['深夜区分3']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分3']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['深夜区分3']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['深夜区分3']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['深夜区分3']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分3']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        深夜区分4
                    </td>
                    <td class="<?= h($className[$applyKubun]['深夜区分4']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分4']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['深夜区分4']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['深夜区分4']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['深夜区分4']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分4']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        残業設定
                    </td>
                    <td class="<?= h($className[$applyKubun]['残業UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['残業UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['残業UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['残業UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['残業UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['残業UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        基本単価設定
                    </td>
                    <td class="<?= h($className[$applyKubun]['基本単価UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['基本単価UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['基本単価UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['基本単価UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['基本単価UP設定']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['基本単価UP設定']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        従業員別単価に適用
                    </td>
                    <td class="<?= h($className[$applyKubun]['特定単価UP区分']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                            <span><?= h($kintaiTimeData['old'][$applyKubun]['特定単価UP区分']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($meisaiData as $row): ?>
                        <td class="<?= h($className[$applyKubun]['特定単価UP区分']) ?>">
                            <?php if (array_key_exists($applyKubun, $row)): ?>
                                <span><?= h($row[$applyKubun]['特定単価UP区分']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="<?= h($className[$applyKubun]['特定単価UP区分']) ?>">
                        <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                            <span><?= h($kintaiTimeData['new'][$applyKubun]['特定単価UP区分']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerKintaiTimeDetail', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('resultMessage_loadLayerKintaiTimeDetail', ['val' => h($resultMessage)]); ?>