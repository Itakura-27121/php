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
 * @var array         $kintaiData
 * @var array         $kintaiTrafficCostData
 * @var array         $kintaiCountData
 * @var array         $kintaiTimeData
 * @var array         $applyKubunList
 * @var array         $kintaiFixedTimeSettingData
 * @var array         $kintaiFixedTimeSettingDataByMonth
 * @version  Rev 21.7.12 No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 */
?>

<div id="layerContainer_loadLayerKintaiMaster">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠基本マスタ変更履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerKintaiMaster" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerKintaiMaster" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerKintaiMaster" class="notice-message"></span>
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
        <table id="detailTable_loadLayerKintaiMaster" class="criteria-table">
            <tr>
                <td colspan="2">
                    <div class="different-item-area">
                        <table>
                            <tr>
                                <td class="record-cell-different different-item"></td>
                            </tr>
                        </table>
                        ：月度開始時より変更のあった項目
                    </div>
                </td>
                <td class="record-cell-kintai-time table-cell-center">
                    月度開始時設定
                </td>
                <td class="record-cell-kintai-time table-cell-center">
                    最新設定
                </td>
            </tr>
            <tr>
                <td colspan="4" class="criteria-cell-label">
                    <div class="flexbox-space-between">
                        <div>
                            基本設定
                        </div>
                        <div>
                            <?php if ($kintaiData['showButtonCheckLogAll']): ?>
                                <div id="checkKintaiBaseLogAll" class="reset-criteria-button text-button check-log-all">
                                    全ての変更履歴を確認
                                </div>
                            <?php else: ?>
                                変更なし
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="record-cell-kintai-time">
                    勤怠締日
                </td>
                <td class="record-cell-kintai-time">
                    社員
                </td>
                <td class="<?= h($kintaiData['className']['締日']) ?>">
                    <span><?= h($kintaiData['old']['締日']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['締日']) ?>">
                    <span><?= h($kintaiData['new']['締日']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    PA
                </td>
                <td class="<?= h($kintaiData['className']['締日PA']) ?>">
                    <span><?= h($kintaiData['old']['締日PA']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['締日PA']) ?>">
                    <span><?= h($kintaiData['new']['締日PA']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    人件費適用
                </td>
                <td class="<?= h($kintaiData['className']['人件費適用区分']) ?>">
                    <span><?= h($kintaiData['old']['人件費適用区分']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['人件費適用区分']) ?>">
                    <span><?= h($kintaiData['new']['人件費適用区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    人件費まるめ
                </td>
                <td class="<?= h($kintaiData['className']['人件費まるめ区分']) ?>">
                    <span><?= h($kintaiData['old']['人件費まるめ区分']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['人件費まるめ区分']) ?>">
                    <span><?= h($kintaiData['new']['人件費まるめ区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    人件費端数
                </td>
                <td class="<?= h($kintaiData['className']['金額計算端数']) ?>">
                    <span><?= h($kintaiData['old']['金額計算端数']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['金額計算端数']) ?>">
                    <span><?= h($kintaiData['new']['金額計算端数']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    月給計上
                </td>
                <td class="<?= h($kintaiData['className']['月給計上']) ?>">
                    <span><?= h($kintaiData['old']['月給計上']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['月給計上']) ?>">
                    <span><?= h($kintaiData['new']['月給計上']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    月給単価算出
                </td>
                <td class="<?= h($kintaiData['className']['月給単価算出']) ?>">
                    <span><?= h($kintaiData['old']['月給単価算出']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['月給単価算出']) ?>">
                    <span><?= h($kintaiData['new']['月給単価算出']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    交通費計上
                </td>
                <td class="<?= h($kintaiData['className']['交通費計上']) ?>">
                    <span><?= h($kintaiData['old']['交通費計上']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['交通費計上']) ?>">
                    <span><?= h($kintaiData['new']['交通費計上']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    社員研修期間区分
                </td>
                <td class="<?= h($kintaiData['className']['社員研修期間区分']) ?>">
                    <span><?= h($kintaiData['old']['社員研修期間区分']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['社員研修期間区分']) ?>">
                    <span><?= h($kintaiData['new']['社員研修期間区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    社員研修在籍期間月日区分
                </td>
                <td class="<?= h($kintaiData['className']['社員研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['old']['社員研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['old']['社員研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($kintaiData['className']['社員研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['new']['社員研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['new']['社員研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    社員研修期間
                </td>
                <td class="<?= h($kintaiData['className']['社員研修期間']) ?>">
                    <span><?= h($kintaiData['old']['社員研修期間']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['社員研修期間']) ?>">
                    <span><?= h($kintaiData['new']['社員研修期間']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ﾊﾟｰﾄ研修期間区分
                </td>
                <td class="<?= h($kintaiData['className']['ﾊﾟｰﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['old']['ﾊﾟｰﾄ研修期間区分']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['ﾊﾟｰﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['new']['ﾊﾟｰﾄ研修期間区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ﾊﾟｰﾄ研修在籍期間月日区分
                </td>
                <td class="<?= h($kintaiData['className']['ﾊﾟｰﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['old']['ﾊﾟｰﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['old']['ﾊﾟｰﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($kintaiData['className']['ﾊﾟｰﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['new']['ﾊﾟｰﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['new']['ﾊﾟｰﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ﾊﾟｰﾄ研修期間
                </td>
                <td class="<?= h($kintaiData['className']['ﾊﾟｰﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['old']['ﾊﾟｰﾄ研修期間']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['ﾊﾟｰﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['new']['ﾊﾟｰﾄ研修期間']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ｱﾙﾊﾞｲﾄ研修期間区分
                </td>
                <td class="<?= h($kintaiData['className']['ｱﾙﾊﾞｲﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間区分']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['ｱﾙﾊﾞｲﾄ研修期間区分']) ?>">
                    <span><?= h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修期間区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ｱﾙﾊﾞｲﾄ研修在籍期間月日区分
                </td>
                <td class="<?= h($kintaiData['className']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($kintaiData['className']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?>">
                    <?php If ( h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修期間区分']) === '在籍期間' ) : ?>
                        <span><?= h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="record-cell-kintai-time">
                    ｱﾙﾊﾞｲﾄ研修期間
                </td>
                <td class="<?= h($kintaiData['className']['ｱﾙﾊﾞｲﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['ｱﾙﾊﾞｲﾄ研修期間']) ?>">
                    <span><?= h($kintaiData['new']['ｱﾙﾊﾞｲﾄ研修期間']) ?></span>
                </td>
            </tr>
            <tr>
                <td rowspan="3" class="record-cell-kintai-time">
                    端数処理
                </td>
                <td class="record-cell-kintai-time">
                    出勤時間
                </td>
                <td class="<?= h($kintaiData['className']['端数処理_出勤時間']) ?>">
                    <span><?= h($kintaiData['old']['端数処理_出勤時間']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['端数処理_出勤時間']) ?>">
                    <span><?= h($kintaiData['new']['端数処理_出勤時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    退勤時間
                </td>
                <td class="<?= h($kintaiData['className']['端数処理_退勤時間']) ?>">
                    <span><?= h($kintaiData['old']['端数処理_退勤時間']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['端数処理_退勤時間']) ?>">
                    <span><?= h($kintaiData['new']['端数処理_退勤時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    休憩時間
                </td>
                <td class="<?= h($kintaiData['className']['端数処理_休憩時間']) ?>">
                    <span><?= h($kintaiData['old']['端数処理_休憩時間']) ?></span>
                </td>
                <td class="<?= h($kintaiData['className']['端数処理_休憩時間']) ?>">
                    <span><?= h($kintaiData['new']['端数処理_休憩時間']) ?></span>
                </td>
            </tr>
            <?php if ($kintaiTrafficCostData['showTrafficCost']): ?>
                <tr>
                    <td colspan="4" class="criteria-cell-label">
                        <div class="flexbox-space-between">
                            <div>
                                交通費上限
                            </div>
                            <div>
                                <?php if ($kintaiTrafficCostData['showButtonCheckLogAll']): ?>
                                    <div id="checkKintaiTrafficCostLogAll" class="reset-criteria-button text-button check-log-all">
                                        全ての変更履歴を確認
                                    </div>
                                <?php else: ?>
                                    変更なし
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="record-cell-kintai-time">
                        交通費上限
                    </td>
                    <td class="<?= h($kintaiTrafficCostData['className']['交通費上限']) ?>">
                        <?php if ($kintaiTrafficCostData['old']['交通費上限'] !== ''): ?>
                            <span><?= h(number_format((float)$kintaiTrafficCostData['old']['交通費上限'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="<?= h($kintaiTrafficCostData['className']['交通費上限']) ?>">
                        <?php if ($kintaiTrafficCostData['new']['交通費上限'] !== ''): ?>
                            <span><?= h(number_format((float)$kintaiTrafficCostData['new']['交通費上限'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($kintaiCountData['showCount']): ?>
                <?php if ((int)$kintaiCountData['countUseNumber'] > 0): ?>
                    <tr>
                        <td colspan="4" class="criteria-cell-label">
                            <div class="flexbox-space-between">
                                <div>
                                    カウント単価設定
                                </div>
                                <div>
                                    <?php if ($kintaiCountData['showButtonCheckLogAll']): ?>
                                        <div id="checkKintaiCountTankaLogAll" class="reset-criteria-button text-button check-log-all">
                                            全ての変更履歴を確認
                                        </div>
                                    <?php else: ?>
                                        変更なし
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php for ($i = 1; $i <= (int)$kintaiCountData['countUseNumber']; $i++): ?>
                    <tr>
                        <td colspan="2" class="record-cell-kintai-time">
                            <span><?= h($kintaiCountData['new']['ｶｳﾝﾄ' . $i . '名称']) ?></span>
                        </td>
                        <td class="<?= h($kintaiCountData['className']['ｶｳﾝﾄ' . $i . '単価']) ?>">
                            <?php if ($kintaiCountData['old']['ｶｳﾝﾄ' . $i . '単価'] !== ''): ?>
                                <span><?= h(number_format((float)$kintaiCountData['old']['ｶｳﾝﾄ' . $i . '単価'], 0)) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiCountData['className']['ｶｳﾝﾄ' . $i . '単価']) ?>">
                            <?php if ($kintaiCountData['new']['ｶｳﾝﾄ' . $i . '単価'] !== ''): ?>
                                <span><?= h(number_format((float)$kintaiCountData['new']['ｶｳﾝﾄ' . $i . '単価'], 0)) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endfor; ?>
            <?php endif; ?>
            <?php if ($fcTenpoSetting['showFlag']): ?>
                <tr>
                    <td colspan="4" class="criteria-cell-label">
                        <div class="flexbox-space-between">
                            <div>
                                FC店舗設定
                            </div>
                            <div>
                                <?php if ($fcTenpoSetting['new'] !== $fcTenpoSetting['old']): ?>
                                    <div id="checkKintaiFcTenpoLogAll" class="reset-criteria-button text-button check-log-all">
                                        全ての変更履歴を確認
                                    </div>
                                <?php else: ?>
                                    変更なし
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="record-cell-kintai-time">
                        勤怠基本設定
                    </td>
                    <td class="<?= h($fcTenpoSetting['className']) ?>">
                        <span><?= h($fcTenpoSetting['old']) ?></span>
                    </td>
                    <td class="<?= h($fcTenpoSetting['className']) ?>">
                        <span><?= h($fcTenpoSetting['new']) ?></span>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($kintaiTimeData['showTime']): ?>
                <tr>
                    <td colspan="4" class="criteria-cell-label">
                        <div class="flexbox-space-between">
                            <div>
                                時間帯設定
                            </div>
                            <div>
                                <?php if ($kintaiTimeData['showButtonCheckLogAll']): ?>
                                    <div id="checkKintaiTimeLogAll" class="reset-criteria-button text-button check-log-all">
                                        全ての変更履歴を確認
                                    </div>
                                <?php else: ?>
                                    変更なし
                                <?php endif; ?>
                            </div>
                        </div>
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
                            <td class="<?= h($kintaiTimeData['className'][$applyKubun]['適用対象期間']) ?>">
                                <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                    <span><?= $kintaiTimeData['old'][$applyKubun]['適用対象期間'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="<?= h($kintaiTimeData['className'][$applyKubun]['適用対象期間']) ?>">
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
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['優先順位']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['優先順位']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['優先順位']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['優先順位']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価1開始時間
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価1開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価1開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価1開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価1開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価2開始時間
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価2開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価2開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価2開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価2開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価3開始時間
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価3開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価3開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価3開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価3開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価4開始時間
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価4開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価4開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価4開始時間']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価4開始時間']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価1UP設定
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価1UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価1UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価1UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価1UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価2UP設定
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価2UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価2UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価2UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価2UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価3UP設定
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価3UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価3UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価3UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価3UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            単価4UP設定
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価4UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['単価4UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['単価4UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['単価4UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            深夜区分1
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分1']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分1']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分1']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分1']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            深夜区分2
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分2']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分2']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分2']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分2']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            深夜区分3
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分3']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分3']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分3']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分3']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            深夜区分4
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分4']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['深夜区分4']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['深夜区分4']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['深夜区分4']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            残業設定
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['残業UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['残業UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['残業UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['残業UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            基本単価設定
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['基本単価UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['基本単価UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['基本単価UP設定']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['基本単価UP設定']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="record-cell-kintai-time">
                            従業員別単価に適用
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['特定単価UP区分']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['old'])): ?>
                                <span><?= h($kintaiTimeData['old'][$applyKubun]['特定単価UP区分']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="<?= h($kintaiTimeData['className'][$applyKubun]['特定単価UP区分']) ?>">
                            <?php if (array_key_exists($applyKubun, $kintaiTimeData['new'])): ?>
                                <span><?= h($kintaiTimeData['new'][$applyKubun]['特定単価UP区分']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php /*TODO: ３次以降のみ有効*/ ?>
            <?php if (true): ?>
            <tr>
                <td colspan="4" class="criteria-cell-label">
                    <div class="flexbox-space-between">
                        <div>
                            所定時間所定日数設定
                        </div>
                        <div>
                            <?php if ($kintaiFixedTimeSettingData['showButtonCheckLogAll']): ?>
                                <div id="checkKintaiFixedTimeSettingLogAll" class="reset-criteria-button text-button check-log-all">
                                    全ての変更履歴を確認
                                </div>
                            <?php else: ?>
                                変更なし
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="record-cell-kintai-time">
                    半日所定時間
                </td>
                <td class="record-cell-kintai-time">
                    社員
                </td>
                <td class="<?= h($kintaiFixedTimeSettingData['className']['半日所定時間']) ?>">
                    <span><?= h($kintaiFixedTimeSettingData['old']['半日所定時間']) ?></span>
                </td>
                <td class="<?= h($kintaiFixedTimeSettingData['className']['半日所定時間']) ?>">
                    <span><?= h($kintaiFixedTimeSettingData['new']['半日所定時間']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    PA
                </td>
                <td class="<?= h($kintaiFixedTimeSettingData['className']['半日所定時間PA']) ?>">
                    <span><?= h($kintaiFixedTimeSettingData['old']['半日所定時間PA']) ?></span>
                </td>
                <td class="<?= h($kintaiFixedTimeSettingData['className']['半日所定時間PA']) ?>">
                    <span><?= h($kintaiFixedTimeSettingData['new']['半日所定時間PA']) ?></span>
                </td>
            </tr>
                <tr>
                    <td rowspan="2" class="record-cell-kintai-time">
                        日所定時間
                    </td>
                    <td class="record-cell-kintai-time">
                        社員
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingData['className']['日所定時間']) ?>">
                        <span><?= h($kintaiFixedTimeSettingData['old']['日所定時間']) ?></span>
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingData['className']['日所定時間']) ?>">
                        <span><?= h($kintaiFixedTimeSettingData['new']['日所定時間']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td class="record-cell-kintai-time">
                        PA
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingData['className']['日所定時間PA']) ?>">
                        <span><?= h($kintaiFixedTimeSettingData['old']['日所定時間PA']) ?></span>
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingData['className']['日所定時間PA']) ?>">
                        <span><?= h($kintaiFixedTimeSettingData['new']['日所定時間PA']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td colspan="4" class="criteria-cell-label">
                        <div class="flexbox-space-between">
                            <div>
                                月所定時間所定日数設定
                            </div>
                            <div>
                                <?php if ($kintaiFixedTimeSettingDataByMonth['showButtonCheckLogAll']): ?>
                                    <div id="checkKintaiFixedTimeSettingDataByMonthLogAll" class="reset-criteria-button text-button check-log-all">
                                        全ての変更履歴を確認
                                    </div>
                                <?php else: ?>
                                    変更なし
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="record-cell-kintai-time">
                        月所定時間
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingDataByMonth['className']['月所定時間']) ?>">
                        <span><?= h($kintaiFixedTimeSettingDataByMonth['old']['月所定時間']) ?></span>
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingDataByMonth['className']['月所定時間']) ?>">
                        <span><?= h($kintaiFixedTimeSettingDataByMonth['new']['月所定時間']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="record-cell-kintai-time">
                        月所定日数
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingDataByMonth['className']['月所定日数']) ?>">
                        <span><?= h($kintaiFixedTimeSettingDataByMonth['old']['月所定日数']) ?></span>
                    </td>
                    <td class="<?= h($kintaiFixedTimeSettingDataByMonth['className']['月所定日数']) ?>">
                        <span><?= h($kintaiFixedTimeSettingDataByMonth['new']['月所定日数']) ?></span>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
        <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($requestData['kigyoCode'])]); ?>
        <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($requestData['ownerKigyoCode'])]); ?>
        <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($requestData['tenpoCode'])]); ?>
        <?= $this->AspitFood->hidden('shainCode', ['val' => h($requestData['shainCode'])]); ?>
        <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($requestData['displayShainCode'])]); ?>
        <?= $this->AspitFood->hidden('shainName', ['val' => h($requestData['shainName'])]); ?>
        <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($requestData['targetGetsudo'])]); ?>
        <?= $this->AspitFood->hidden('getsudo', ['val' => h($requestData['getsudo'])]); ?>
        <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($requestData['getsudoDateFrom'])]); ?>
        <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($requestData['getsudoDateTo'])]); ?>
        <?= $this->AspitFood->hidden('fcMode', ['val' => h($requestData['fcMode'])]); ?>
        <?= $this->AspitFood->hidden('fcTenpoSetting', ['val' => h($requestData['fcTenpoSetting'])]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerKintaiMaster" value="<?= h($resultCode) ?>"/>
