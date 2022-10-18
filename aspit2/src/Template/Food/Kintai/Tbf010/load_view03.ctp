<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $kintaiData
 * @var mixed[]       $ouenDataList
 * @var bool          $isNewInsert
 * @var mixed[]       $kintaiBaseMasterData
 * @var mixed[]       $targetDateList
 * @var mixed[]       $employeeList
 * @var mixed[]       $requestData
 * @var mixed[]       $ouenMotoTenpoList
 * @var mixed[]       $ouenSakiTenpoList
 * @var string        $resultMessage
 * @var bool          $isEditable
 *
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 22.7.7  V2A9-301 iOS15・iPadOS15対応(s-1139) by中間
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">
            応援設定
        </div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
    <?php if ($resultMessage === ''): ?>
        <div id="view03Meisai">
            <table id="insertTable">
                <tr>
                    <td class="criteria-cell-label table-cell-center"><label>対象日</label></td>
                    <td class="criteria-cell-label table-cell-center"><label>出勤</label></td>
                    <td class="criteria-cell-label table-cell-center"><label>退勤</label></td>
                    <td class="criteria-cell-label table-cell-center traffic-cost <?= h($kintaiData['表示用自店交通費クラス名']); ?>">
                        <label>自店交通費</label></td>
                    <td style="border: none"></td>
                </tr>
                <tr>
                    <?php if ($isNewInsert): ?>
                        <td id="targetDateList">
                            <?= $this->AspitFood->select('targetDate', $targetDateList, ['val' => $requestData['nengappi'], 'id' => 'targetDate', 'class' => 'ouenRewriteInfo']) ?>
                        </td>
                    <?php else: ?>
                        <td><?= h($kintaiData['表示用年月日']); ?></td>
                    <?php endif; ?>
                    <td><span id="workStart"><?= h($kintaiData['出勤時間']); ?></span></td>
                    <td><span id="workEnd"><?= h($kintaiData['退勤時間']); ?></span></td>
                    <td class="traffic-cost <?= h($kintaiData['表示用自店交通費クラス名']); ?>">
                        <?php if ($isEditable): ?>
                            <?= $this->AspitFood->text('displayTrafficCost', 5, ['val' => h($kintaiData['自店交通費']), 'id' => 'displayTrafficCost', 'class' => 'numeric-5']); ?>
                        <?php else: ?>
                            <?= h($kintaiData['自店交通費']); ?>
                        <?php endif; ?>
                        円
                    </td>
                    <td style="border: none"></td>
                    <?= $this->AspitFood->hidden('trafficCost', ['val' => h($kintaiData['自店交通費'])]); ?>
                    <?php if (!$isNewInsert): ?>
                        <?= $this->AspitFood->hidden('targetDate', ['val' => h($kintaiData['年月日'])]); ?>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td colspan="3" class="criteria-cell-label table-cell-center"><label>所属店舗名</label></td>
                    <td colspan="2" class="criteria-cell-label table-cell-center"><label>所属部署名</label></td>
                    <td class="criteria-cell-label table-cell-center"><label>従業員コード</label></td>
                    <td class="criteria-cell-label table-cell-center"><label>従業員名</label></td>
                </tr>
                <tr>
                    <?php if ($isNewInsert): ?>
                        <td colspan="3">
                            <?= $this->AspitFood->select('ouenMotoTenpoList', $ouenMotoTenpoList, ['val' => $kintaiData['応援元店舗コード'], 'class' => 'width-full']) ?>
                        </td>
                    <?php else: ?>
                        <td colspan="3"><?= h($kintaiData['応援元店舗名']); ?></td>
                    <?php endif; ?>
                    <td colspan="2"><span id="ouenMotoBushoName"><?= h($kintaiData['応援元部署名']); ?></span></td>
                    <td><span id="shainCode"><?= h($kintaiData['表示用社員コード']); ?></span></td>
                    <?php if ($isNewInsert): ?>
                        <td id="employeeList">
                            <?= $this->AspitFood->select('employee', $employeeList, ['val' => $requestData['shainCode'], 'id' => 'employee', 'class' => 'width-full ouenRewriteInfo']) ?>
                        </td>
                    <?php else: ?>
                        <td><?= h($kintaiData['氏名']); ?></td>
                    <?php endif; ?>
                    <?php if (!$isNewInsert): ?>
                        <?= $this->AspitFood->hidden('ouenMotoTenpoList', ['val' => h($kintaiData['応援元店舗コード'])]); ?>
                        <?= $this->AspitFood->hidden('employee', ['val' => h($kintaiData['社員CD'])]); ?>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td colspan="3" class="criteria-cell-label table-cell-center"><label>管理区分1</label></td>
                    <td colspan="2" class="criteria-cell-label table-cell-center"><label>管理区分2</label></td>
                    <td colspan="2" class="criteria-cell-label table-cell-center"><label>管理区分3</label></td>
                </tr>
                <tr>
                    <td colspan="3"><span id="kanriKubunName1"><?= h($kintaiData['管理区分名称1']); ?></span></td>
                    <td colspan="2"><span id="kanriKubunName2"><?= h($kintaiData['管理区分名称2']); ?></span></td>
                    <td colspan="2"><span id="kanriKubunName3"><?= h($kintaiData['管理区分名称3']); ?></span></td>
                </tr>
                <tr>
                    <td colspan="7" class="criteria-cell-label table-cell-center"><label>備考</label></td>
                </tr>
                <tr>
                    <td colspan="7"><span id="remarks"><?= h($kintaiData['備考']); ?></span></td>
                </tr>
            </table>
            <label class="traffic-cost <?= h($kintaiData['表示用自店交通費クラス名']); ?>">※自店交通費は、その日1日に支払われる交通費です。応援交通費は含みません。</label>
            <table id="insertTable_2" class="detail-table">
                <thead>
                <tr>
                    <td><label>応援先店舗名</label></td>
                    <td><label>応援先部署名</label></td>
                    <td><label>開始時刻</label></td>
                    <td><label>終了時刻</label></td>
                    <td><label>応援交通費</label></td>
                    <?php for ($i = 1; $i <= (int)$kintaiBaseMasterData['カウント使用数']; $i++): ?>
                        <td>
                            <div class="count-name">
                                <label><?= h($kintaiBaseMasterData['ｶｳﾝﾄ' . $i . '名称']); ?></label>
                                <?= $this->AspitFood->hidden('countName' . $i, ['val' => h($kintaiBaseMasterData['ｶｳﾝﾄ' . $i . '名称'])]); ?>
                            </div>
                        </td>
                    <?php endfor; ?>
                    <?php if ($isEditable): ?>
                        <td class="clear-button"><label>クリア</label></td>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($ouenDataList as $key => $row): ?>
                    <tr>
                        <?php if ($isEditable): ?>
                            <td class="ouen-saki-tenpo">
                                <?php if ($ouenSakiTenpoList): ?>
                                    <?= $this->AspitFood->select('ouenSakiTenpo_' . h($key), $ouenSakiTenpoList, ['val' => h($row['応援先店舗コード']), 'id' => 'ouenSakiTenpo_' . h($key), 'class' => 'width-full']) ?>
                                <?php else: ?>
                                    <?= h($row['応援先店舗名']); ?>
                                    <?= $this->AspitFood->hidden('ouenSakiTenpo_' . h($key), ['val' => h($row['応援先店舗コード'])]); ?>
                                <?php endif; ?>
                            </td>
                            <td class="ouen-saki-busho">
                                <?= $this->AspitFood->select('ouenSakiBusho_' . h($key), [], ['id' => 'ouenSakiBusho_' . h($key), 'class' => 'width-full']) ?>
                                <?php $bushoPkey = str_pad($row['応援先店舗コード'], 4, '0', STR_PAD_LEFT) . str_pad($row['応援先部署コード'], 4, '0', STR_PAD_LEFT); ?>
                                <?= $this->AspitFood->hidden('ouenSakiBushoCode_' . h($row['応援先店舗コード']), ['id' => 'ouenSakiBushoCode_' . h($key), 'value' => $row['応援先部署コード'], 'data-id' => h($key)]) ?>
                                <?= $this->AspitFood->hidden('ouenSakiBushoName_' . h($row['応援先店舗コード']), ['id' => 'ouenSakiBushoName_' . h($key), 'value' => $row['応援先部署名']]) ?>
                            </td>
                            <td class="work-start"><?= $this->AspitFood->text('workStart_' . h($key), 5, ['val' => h($row['応援開始時間']), 'class' => 'numeric-5']); ?></td>
                            <td class="work-end"><?= $this->AspitFood->text('workEnd_' . h($key), 5, ['val' => h($row['応援終了時間']), 'class' => 'numeric-5']); ?></td>
                            <td class="ouen-traffic-cost">
                                <?php if ($this->isTablet()): ?>
                                    <div id="displayOuenTrafficCost_<?= h($key) ?>"  class="numeric-5 number-text number11 displayOuenTrafficCost"><?= h(number_format($row['応援交通費'], 0)) ?></div>
                                <?php else: ?>
                                    <?= $this->AspitFood->text('displayOuenTrafficCost_' . h($key), 5, ['val' => h($row['表示用応援交通費']), 'class' => 'numeric-5']); ?>
                                <?php endif; ?>
                                円 交通費負担：
                                <?= $this->AspitFood->radio('trafficCostPaymentMoto_' . h($key), ['0' => '応援元', '1' => '応援先'], ['val' => h($row['交通費支払元'])]); ?>
                                <?= $this->AspitFood->hidden('ouenTrafficCost_' . h($key), ['val' => h($row['応援交通費'])]); ?>
                            </td>
                            <?php for ($i = 1; $i <= (int)$kintaiBaseMasterData['カウント使用数']; $i++): ?>
                                <td class="count-name">
                                    <?= $this->AspitFood->text('count' . $i . '_' . h($key), 2, ['val' => h((($row['ｶｳﾝﾄ' . $i] === '0') ? '' : $row['ｶｳﾝﾄ' . $i])), 'class' => 'numeric-2 input-count']); ?>
                                </td>
                            <?php endfor; ?>
                            <td class="clear-button">
                                <div class="reset-criteria-button text-button clear">
                                    クリア
                                </div>
                            </td>
                            <?php /* 応援先部署リスト作成用 */ ?>
                            <?= $this->AspitFood->hidden('ouenSakiTenpoDefault_' . h($key), ['val' => h($row['応援先店舗コード'])]); ?>
                            <?= $this->AspitFood->hidden('ouenSakiBushoDefault_' . h($key), ['val' => h($row['応援先部署コード'])]); ?>
                            <?php /* 変更フラグ用に初期値を保持しておく */ ?>
                            <?= $this->AspitFood->hidden('ouenTrafficCostDefault_' . h($key), ['val' => h($row['応援交通費'])]); ?>
                            <?= $this->AspitFood->hidden('trafficCostPaymentMotoDefault_' . h($key), ['val' => h($row['交通費支払元'])]); ?>
                        <?php else: ?>
                            <td class="ouen-saki-tenpo">
                                <?= h($row['応援先店舗名']); ?>
                                <?= $this->AspitFood->hidden('ouenSakiTenpo_' . h($key), ['val' => h($row['応援先店舗コード'])]); ?>
                            </td>
                            <td class="ouen-saki-busho busho-name">
                                <?= h($row['応援先部署名']); ?>
                            </td>
                            <td class="work-start"><?= h($row['応援開始時間']) ?></td>
                            <td class="work-end"><?= h($row['応援終了時間']) ?></td>
                            <td class="ouen-traffic-cost">
                                <?= h($row['表示用応援交通費']) ?>
                                <?= ($row['交通費支払元'] === '0') ? '（応援元）' : '（応援先）' ?>
                            </td>
                            <?php for ($i = 1; $i <= (int)$kintaiBaseMasterData['カウント使用数']; $i++): ?>
                                <td class="count-name">
                                    <?= h((($row['ｶｳﾝﾄ' . $i] === '0') ? '' : $row['ｶｳﾝﾄ' . $i])); ?>
                                </td>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($isEditable): ?>
                <div class="flexbox-space-between">
                    <div>
                        <div id="actionRowInsert" class="reset-criteria-button text-button">
                            応援先追加
                        </div>
                    </div>
                    <div></div>
                </div>
                <div class="flexbox-center">
                    <?php if (!$isNewInsert): ?>
                        <div id="actionDelete" class="request-action-button text-button">
                            削除
                        </div>
                    <?php endif; ?>
                    <div id="actionInsert" class="request-action-button text-button">
                        保存
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?= $this->AspitFood->hidden('shoriMode', ['val' => '']); ?>
        <?= $this->AspitFood->hidden('kigyoCode', ['class' => 'ouenRewriteInfo', 'val' => h($requestData['kigyoCode'])]); ?>
        <?= $this->AspitFood->hidden('trafficCostDefault', ['val' => h($kintaiData['自店交通費'])]); ?>
        <?= $this->AspitFood->hidden('trafficCostKubun', ['val' => h($kintaiData['交通費区分'])]); ?>
        <?= $this->AspitFood->hidden('shainTrafficCost', ['val' => h($kintaiData['社員交通費'])]); ?>
        <?= $this->AspitFood->hidden('ouenMotoTenpo', ['val' => h($kintaiData['応援元店舗コード'])]); ?>
        <?= $this->AspitFood->hidden('ouenMotoBusho', ['val' => h($kintaiData['応援元部署コード'])]); ?>
        <?= $this->AspitFood->hidden('workStartRoundUnit', ['val' => h($kintaiBaseMasterData['出勤時間'])]); ?>
        <?= $this->AspitFood->hidden('workEndRoundUnit', ['val' => h($kintaiBaseMasterData['退勤時間'])]); ?>
        <?= $this->AspitFood->hidden('employeeKubun', ['val' => h($requestData['employee'])]); ?>
        <?= $this->AspitFood->hidden('trafficCostAdditionKubun', ['val' => h($kintaiBaseMasterData['交通費加算区分'])]); ?>
        <?= $this->AspitFood->hidden('fcMode', ['class' => 'ouenRewriteInfo', 'val' => h($requestData['fcMode'])]); ?>
        <?= $this->AspitFood->hidden('inputTenpo', ['class' => 'ouenRewriteInfo', 'val' => h($requestData['inputTenpo'])]); ?>
        <?= $this->AspitFood->hidden('shainKubun', ['val' => h($kintaiData['社員区分'])]); ?>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('resultMessage', ['val' => h($resultMessage)]); ?>
    <?= $this->AspitFood->hidden('meisaiCount', ['val' => h(count($ouenDataList))]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php if ($resultMessage === ''): ?>
        <table id="ouenDataTemplateTable" class="display-none">
            <tbody>
            <tr>
                <td class="ouen-saki-tenpo">
                    <?php if ($ouenSakiTenpoList): ?>
                        <?= $this->AspitFood->select('ouenSakiTenpo', $ouenSakiTenpoList, ['class' => 'width-full ouenSakiTenpo']) ?>
                    <?php else: ?>
                        <?= h($this->getAspitSession()->workBrcName()); ?>
                        <?= $this->AspitFood->hidden('', ['class' => 'ouenSakiTenpo', 'val' => h($this->getAspitSession()->workBrcCode())]); ?>
                    <?php endif; ?>
                </td>
                <td class="ouen-saki-busho">
                    <?= $this->AspitFood->select('', [], ['class' => 'width-full ouenSakiBusho']) ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'ouenSakiBushoCode']) ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'ouenSakiBushoName']) ?>
                </td>
                <td class="work-start">
                    <?= $this->AspitFood->text('', 5, ['class' => 'numeric-5 workStart']); ?>
                </td>
                <td class="work-end">
                    <?= $this->AspitFood->text('', 5, ['class' => 'numeric-5 workEnd']); ?>
                </td>
                <td class="ouen-traffic-cost">
                    <?php if ($this->isTablet()): ?>
                        <div class="numeric-5 number-text number11 displayOuenTrafficCost">0</div>
                    <?php else: ?>
                        <?= $this->AspitFood->text('', 5, ['class' => 'numeric-5 displayOuenTrafficCost']); ?>
                    <?php endif; ?>
                    円 交通費負担：
                    <?= $this->AspitFood->radio('', ['0' => '応援元', '1' => '応援先'], ['class' => 'trafficCostPaymentMoto']); ?>
                    <?= $this->AspitFood->hidden('', ['class' => 'ouenTrafficCost', 'val' => '']); ?>
                </td>
                <?php for ($i = 1; $i <= (int)$kintaiBaseMasterData['カウント使用数']; $i++): ?>
                    <td class="count-name">
                        <?= $this->AspitFood->text('', 2, ['class' => 'numeric-2 input-count count' . $i]); ?>
                    </td>
                <?php endfor; ?>
                <td class="clear-button">
                    <div class="reset-criteria-button text-button clear">
                        クリア
                    </div>
                </td>
                <?php /* 応援先部署リスト作成用 */ ?>
                <?= $this->AspitFood->hidden('', ['class' => 'ouenSakiTenpoDefault', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('', ['class' => 'ouenSakiBushoDefault', 'val' => '']); ?>
                <?php /* 変更フラグ用に初期値を保持しておく */ ?>
                <?= $this->AspitFood->hidden('', ['class' => 'ouenTrafficCostDefault', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('', ['class' => 'trafficCostPaymentMotoDefault', 'val' => '']); ?>
            </tr>
            </tbody>
        </table>
    <?php endif; ?>
</div>

