<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $shainData
 * @var array         $trafficCostData
 * @var array         $requestData
 * @var array         $shainFixedTimeSettingData
 * @version  Rev 21.7.12 No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 */
?>

<div id="layerContainer_loadLayerShainMaster">
    <div class="flexbox-space-between">
        <div class="title-main">従業員マスタ変更履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerShainMaster" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShainMaster" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShainMaster" class="notice-message"></span>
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
        <table id="detailTable_loadLayerShainMaster" class="criteria-table">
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
                            基本情報
                        </div>
                        <div>
                            <?php if ($shainData['showButtonCheckLogAll']): ?>
                                <div id="checkShainBaseLogAll" class="reset-criteria-button text-button check-log-all">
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
                    従業員区分
                </td>
                <td class="<?= h($shainData['className']['社員区分']) ?>">
                    <span><?= h($shainData['old']['社員区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['社員区分']) ?>">
                    <span><?= h($shainData['new']['社員区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td rowspan="5" class="record-cell-kintai-time">
                    所属
                </td>
                <td class="record-cell-kintai-time">
                    店舗名
                </td>
                <td class="<?= h($shainData['className']['店舗名称']) ?>">
                    <span><?= h($shainData['old']['店舗名称']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['店舗名称']) ?>">
                    <span><?= h($shainData['new']['店舗名称']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    部署名
                </td>
                <td class="<?= h($shainData['className']['部署名称']) ?>">
                    <span><?= h($shainData['old']['部署名称']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['部署名称']) ?>">
                    <span><?= h($shainData['new']['部署名称']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新店舗開始日
                </td>
                <td class="<?= h($shainData['className']['新店舗開始日']) ?>">
                    <span><?= h($shainData['old']['新店舗開始日']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新店舗開始日']) ?>">
                    <span><?= h($shainData['new']['新店舗開始日']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新店舗名
                </td>
                <td class="<?= h($shainData['className']['新店舗名称']) ?>">
                    <span><?= h($shainData['old']['新店舗名称']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新店舗名称']) ?>">
                    <span><?= h($shainData['new']['新店舗名称']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新部署名
                </td>
                <td class="<?= h($shainData['className']['新部署名称']) ?>">
                    <span><?= h($shainData['old']['新部署名称']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新部署名称']) ?>">
                    <span><?= h($shainData['new']['新部署名称']) ?></span>
                </td>
            </tr>
            <tr>
                <td rowspan="26" class="record-cell-kintai-time">
                    人件費
                </td>
                <td class="record-cell-kintai-time">
                    給与区分
                </td>
                <td class="<?= h($shainData['className']['給与区分']) ?>">
                    <span><?= h($shainData['old']['給与区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['給与区分']) ?>">
                    <span><?= h($shainData['new']['給与区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    基本単価
                </td>
                <td class="<?= h($shainData['className']['基本単価']) ?>">
                    <span><?= h($shainData['old']['基本単価']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['基本単価']) ?>">
                    <span><?= h($shainData['new']['基本単価']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    単価1
                </td>
                <td class="<?= h($shainData['className']['単価1']) ?>">
                    <span><?= h($shainData['old']['単価1']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['単価1']) ?>">
                    <span><?= h($shainData['new']['単価1']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    単価2
                </td>
                <td class="<?= h($shainData['className']['単価2']) ?>">
                    <span><?= h($shainData['old']['単価2']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['単価2']) ?>">
                    <span><?= h($shainData['new']['単価2']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    単価3
                </td>
                <td class="<?= h($shainData['className']['単価3']) ?>">
                    <span><?= h($shainData['old']['単価3']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['単価3']) ?>">
                    <span><?= h($shainData['new']['単価3']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    単価4
                </td>
                <td class="<?= h($shainData['className']['単価4']) ?>">
                    <span><?= h($shainData['old']['単価4']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['単価4']) ?>">
                    <span><?= h($shainData['new']['単価4']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    単価UP適用
                </td>
                <td class="<?= h($shainData['className']['単価UP適用区分']) ?>">
                    <span><?= h($shainData['old']['単価UP適用区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['単価UP適用区分']) ?>">
                    <span><?= h($shainData['new']['単価UP適用区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    日給
                </td>
                <td class="<?= h($shainData['className']['日給']) ?>">
                    <span><?= h($shainData['old']['日給']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['日給']) ?>">
                    <span><?= h($shainData['new']['日給']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    月給
                </td>
                <td class="<?= h($shainData['className']['月給']) ?>">
                    <span><?= h($shainData['old']['月給']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['月給']) ?>">
                    <span><?= h($shainData['new']['月給']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新単価開始日
                </td>
                <td class="<?= h($shainData['className']['新単価開始日']) ?>">
                    <span><?= h($shainData['old']['新単価開始日']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新単価開始日']) ?>">
                    <span><?= h($shainData['new']['新単価開始日']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新基本単価
                </td>
                <td class="<?= h($shainData['className']['新基本単価']) ?>">
                    <span><?= h($shainData['old']['新基本単価']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新基本単価']) ?>">
                    <span><?= h($shainData['new']['新基本単価']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新単価1
                </td>
                <td class="<?= h($shainData['className']['新単価1']) ?>">
                    <span><?= h($shainData['old']['新単価1']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新単価1']) ?>">
                    <span><?= h($shainData['new']['新単価1']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新単価2
                </td>
                <td class="<?= h($shainData['className']['新単価2']) ?>">
                    <span><?= h($shainData['old']['新単価2']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新単価2']) ?>">
                    <span><?= h($shainData['new']['新単価2']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新単価3
                </td>
                <td class="<?= h($shainData['className']['新単価3']) ?>">
                    <span><?= h($shainData['old']['新単価3']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新単価3']) ?>">
                    <span><?= h($shainData['new']['新単価3']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新単価4
                </td>
                <td class="<?= h($shainData['className']['新単価4']) ?>">
                    <span><?= h($shainData['old']['新単価4']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新単価4']) ?>">
                    <span><?= h($shainData['new']['新単価4']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新単価UP適用
                </td>
                <td class="<?= h($shainData['className']['新単価UP適用区分']) ?>">
                    <span><?= h($shainData['old']['新単価UP適用区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新単価UP適用区分']) ?>">
                    <span><?= h($shainData['new']['新単価UP適用区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新日給
                </td>
                <td class="<?= h($shainData['className']['新日給']) ?>">
                    <span><?= h($shainData['old']['新日給']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新日給']) ?>">
                    <span><?= h($shainData['new']['新日給']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新月給
                </td>
                <td class="<?= h($shainData['className']['新月給']) ?>">
                    <span><?= h($shainData['old']['新月給']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新月給']) ?>">
                    <span><?= h($shainData['new']['新月給']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修者区分
                </td>
                <td class="<?= h($shainData['className']['研修者区分']) ?>">
                    <span><?= h($shainData['old']['研修者区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['研修者区分']) ?>">
                    <span><?= h($shainData['new']['研修者区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修期間設定区分
                </td>
                <td class="<?= h($shainData['className']['研修期間設定区分']) ?>">
                    <?php If ( h($shainData['old']['研修者区分']) === '研修者である' ) : ?>
                        <span><?= h($shainData['old']['研修期間設定区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($shainData['className']['研修期間設定区分']) ?>">
                    <?php If ( h($shainData['new']['研修者区分']) === '研修者である' ) : ?>
                        <span><?= h($shainData['new']['研修期間設定区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修期間区分
                </td>
                <td class="<?= h($shainData['className']['研修期間区分']) ?>">
                    <?php If ( h($shainData['old']['研修者区分']) === '研修者である' AND $shainData['old']['研修期間設定区分'] !== "勤怠基本マスタに準拠" ) : ?>
                        <span><?= h($shainData['old']['研修期間区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($shainData['className']['研修期間区分']) ?>">
                    <?php If ( h($shainData['new']['研修者区分']) === '研修者である' AND $shainData['new']['研修期間設定区分'] !== "勤怠基本マスタに準拠" ) : ?>
                        <span><?= h($shainData['new']['研修期間区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修在籍期間月日区分
                </td>
                <td class="<?= h($shainData['className']['研修在籍期間月日区分']) ?>">
                    <?php If ( h($shainData['old']['研修者区分']) === '研修者である' AND $shainData['old']['研修期間設定区分'] !== "勤怠基本マスタに準拠" AND $shainData['old']['研修期間区分'] === '在籍期間' ) : ?>
                        <span><?= h($shainData['old']['研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($shainData['className']['研修在籍期間月日区分']) ?>">
                    <?php If ( h($shainData['new']['研修者区分']) === '研修者である' AND $shainData['new']['研修期間設定区分'] !== "勤怠基本マスタに準拠" AND $shainData['new']['研修期間区分'] === '在籍期間' ) : ?>
                        <span><?= h($shainData['new']['研修在籍期間月日区分']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修期間
                </td>
                <td class="<?= h($shainData['className']['研修期間']) ?>">
                    <?php If ( h($shainData['old']['研修者区分']) === '研修者である' AND $shainData['old']['研修期間設定区分'] !== "勤怠基本マスタに準拠" ) : ?>
                        <span><?= h($shainData['old']['研修期間']) ?></span>
                    <?php Endif; ?>
                </td>
                <td class="<?= h($shainData['className']['研修期間']) ?>">
                    <?php If ( h($shainData['new']['研修者区分']) === '研修者である' AND $shainData['new']['研修期間設定区分'] !== "勤怠基本マスタに準拠" ) : ?>
                        <span><?= h($shainData['new']['研修期間']) ?></span>
                    <?php Endif; ?>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修単価区分
                </td>
                <td class="<?= h($shainData['className']['研修単価区分']) ?>">
                    <span><?= h($shainData['old']['研修単価区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['研修単価区分']) ?>">
                    <span><?= h($shainData['new']['研修単価区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修時給
                </td>
                <td class="<?= h($shainData['className']['研修時給']) ?>">
                    <span><?= h($shainData['old']['研修時給']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['研修時給']) ?>">
                    <span><?= h($shainData['new']['研修時給']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    研修日給
                </td>
                <td class="<?= h($shainData['className']['研修日給']) ?>">
                    <span><?= h($shainData['old']['研修日給']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['研修日給']) ?>">
                    <span><?= h($shainData['new']['研修日給']) ?></span>
                </td>
            </tr>
            <tr>
                <td rowspan="7" class="record-cell-kintai-time">
                    交通費
                </td>
                <td class="record-cell-kintai-time">
                    交通費適用区分
                </td>
                <td class="<?= h($shainData['className']['交通費適用区分']) ?>">
                    <span><?= h($shainData['old']['交通費適用区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['交通費適用区分']) ?>">
                    <span><?= h($shainData['new']['交通費適用区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    交通費支給区分
                </td>
                <td class="<?= h($shainData['className']['交通費区分']) ?>">
                    <span><?= h($shainData['old']['交通費区分']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['交通費区分']) ?>">
                    <span><?= h($shainData['new']['交通費区分']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    交通費上限
                </td>
                <td class="<?= h($shainData['className']['交通費上限']) ?>">
                    <span><?= h($shainData['old']['交通費上限']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['交通費上限']) ?>">
                    <span><?= h($shainData['new']['交通費上限']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    交通費
                </td>
                <td class="<?= h($shainData['className']['交通費']) ?>">
                    <span><?= h($shainData['old']['交通費']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['交通費']) ?>">
                    <span><?= h($shainData['new']['交通費']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新交通費開始日
                </td>
                <td class="<?= h($shainData['className']['新交通費開始日']) ?>">
                    <span><?= h($shainData['old']['新交通費開始日']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新交通費開始日']) ?>">
                    <span><?= h($shainData['new']['新交通費開始日']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    新交通費
                </td>
                <td class="<?= h($shainData['className']['新交通費']) ?>">
                    <span><?= h($shainData['old']['新交通費']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['新交通費']) ?>">
                    <span><?= h($shainData['new']['新交通費']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="record-cell-kintai-time">
                    通勤距離
                </td>
                <td class="<?= h($shainData['className']['通勤距離']) ?>">
                    <span><?= h($shainData['old']['通勤距離']) ?></span>
                </td>
                <td class="<?= h($shainData['className']['通勤距離']) ?>">
                    <span><?= h($shainData['new']['通勤距離']) ?></span>
                </td>
            </tr>
            <?php if ($trafficCostData['showOuenTrafficCost']): ?>
                <tr>
                   <td colspan="4" class="criteria-cell-label">
                       <div class="flexbox-space-between">
                           <div>
                               応援交通費
                           </div>
                           <div>
                               <?php if ($trafficCostData['showButtonCheckLogAll']): ?>
                                   <div id="checkShainTrafficCostLogAll" class="reset-criteria-button text-button check-log-all">
                                       全ての変更履歴を確認
                                   </div>
                               <?php else: ?>
                                   変更なし
                               <?php endif; ?>
                           </div>
                       </div>
                   </td>
                </tr>
                <?php foreach ($trafficCostData['data'] as $row): ?>
                    <tr>
                        <td colspan="2" class="record-cell-kintai-time">
                            <span><?= h($row['店舗名称_最新設定']) ?></span>
                        </td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>">
                            <span><?= h($row['交通費支払元_月度開始設定']) . h($row['応援交通費_月度開始設定']) ?></span>
                        </td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>">
                            <span><?= h($row['交通費支払元_最新設定']) . h($row['応援交通費_最新設定']) ?></span>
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
                                月所定時間所定日数設定
                            </div>
                            <div>
                                <?php if ($shainFixedTimeSettingData['showButtonCheckLogAll']): ?>
                                    <div id="checkShainFixedTimeSettingLogAll" class="reset-criteria-button text-button check-log-all">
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
                    <td class="<?= h($shainFixedTimeSettingData['className']['月所定時間']) ?>">
                        <span><?= h($shainFixedTimeSettingData['old']['月所定時間']) ?></span>
                    </td>
                    <td class="<?= h($shainFixedTimeSettingData['className']['月所定時間']) ?>">
                        <span><?= h($shainFixedTimeSettingData['new']['月所定時間']) ?></span>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="record-cell-kintai-time">
                        月所定日数
                    </td>
                    <td class="<?= h($shainFixedTimeSettingData['className']['月所定日数']) ?>">
                        <span><?= h($shainFixedTimeSettingData['old']['月所定日数']) ?></span>
                    </td>
                    <td class="<?= h($shainFixedTimeSettingData['className']['月所定日数']) ?>">
                        <span><?= h($shainFixedTimeSettingData['new']['月所定日数']) ?></span>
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
<input type="hidden" id="resultCode_loadLayerShainMaster" value="<?= h($resultCode) ?>"/>
