<?php
//インポート
use App\Common\Utility\datetimeUtility;
use App\Controller\Food\Kintai\Dao\Tbf050Dao;
use App\View\AspitFoodView;

/**
 * Viewクラス
 * @var AspitFoodView $this
 * コントローラーで設定したView変数
 * @var string        $fcmode
 * @var mixed[]       $kintaiDetail
 * @var string        $inputControl
 * @var mixed[]       $ouenSakiTenpoList
 * @var mixed[]       $meisaiFormData
 * @version  Rev 18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version  Rev 19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 22.7.7  V2A9-301 iOS15・iPadOS15対応(s-1139) by中間
 * @version  Rev 24.5.15  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 * @version  Rev 25.11.28 V2A9-1171 応援交通費の反映仕様改修（s-1387） by 松本
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">勤怠詳細</div>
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
    <?php /*▼▼▼ フォーム要素本体ブロック  ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
    <div id="view03Meisai">
        <input type="hidden" name="rowIndex" id="rowIndex" value="" />
        <input type="hidden" name="workKubunNormalFlg" id="workKubunNormalFlg" value="0" />
        <input type="hidden" name="fcmode" id="fcmode" value="<?= h($fcmode) ?>" />
        <input type="hidden" name="hidCreateDateTime" id="hidCreateDateTime"
            value="<?= h($kintaiDetail[0]['作成日時']) ?>" />
        <input type="hidden" name="hidKigyoCode" id="hidKigyoCode" value="<?= h($kintaiDetail[0]['企業CD']) ?>" />
        <input type="hidden" name="hidEmployeeCode" id="hidEmployeeCode" value="<?= h($kintaiDetail[0]['社員CD']) ?>" />
        <input type="hidden" name="hidDisplayEmployeeCode" id="hidDisplayEmployeeCode"
            value="<?= h($kintaiDetail[0]['表示用社員CD']) ?>" />
        <input type="hidden" name="hidNengappi" id="hidNengappi" value="<?= h($kintaiDetail[0]['年月日']) ?>" />
        <input type="hidden" name="hidEmployeeKubun" id="hidEmployeeKubun" value="<?= h($kintaiDetail[0]['社員区分']) ?>" />
        <input type="hidden" name="hidMeisaiCount" id="hidMeisaiCount" value="" />
        <input type="hidden" name="ouenMotoTenpo" id="ouenMotoTenpo" value="<?= h($kintaiDetail[0]['店舗CD']) ?>" />
        <input type="hidden" name="ouenMotoBusho" id="ouenMotoBusho" value="<?= h($kintaiDetail[0]['部署CD']) ?>" />
        <input type="hidden" name="trafficCostKubun" id="trafficCostKubun" value="<?= h($kintaiDetail[0]['交通費区分']) ?>" />
        <input type="hidden" name="trafficCostEmployee" id="trafficCostEmployee"
            value="<?= h($kintaiDetail[0]['従業員交通費']) ?>" />
        <input type="hidden" name="trafficCostAdditionKubun" id="trafficCostAdditionKubun"
            value="<?= h($kintaiDetail[0]['交通費加算区分']) ?>" />
        <input type="hidden" name="workStartTimeUnit" id="workStartTimeUnit"
            value="<?= h($kintaiDetail[0]['入店時間まるめ']) ?>" />
        <input type="hidden" name="workEndTimeUnit" id="workEndTimeUnit" value="<?= h($kintaiDetail[0]['退店時間まるめ']) ?>" />
        <input type="hidden" name="lateEarlyCalculateKubun" id="lateEarlyCalculateKubun"
            value="<?= h($kintaiDetail[0]['遅刻早退計算区分']) ?>" />
        <input type="hidden" name="hidWorkStartTime" id="hidWorkStartTime" value="<?= h($kintaiDetail[0]['出勤時間']) ?>" />
        <input type="hidden" name="hidWorkEndTime" id="hidWorkEndTime" value="<?= h($kintaiDetail[0]['退勤時間']) ?>" />
        <input type="hidden" name="hidGetsudo" id="hidGetsudo" value="<?= h($meisaiFormData['hidGetsudo']) ?>" />
        <input type="hidden" name="hidEmployeeName" id="hidEmployeeName" value="<?= h($kintaiDetail[0]['氏名']) ?>" />
        <input type="hidden" name="retryCount" id="retryCount" value="0">
        <?php if ($this->isEdge()): ?>
            <input type="hidden" id="hidIsEdge" value="true">
        <?php else: ?>
            <input type="hidden" id="hidIsEdge" value="false">
        <?php endif; ?>
        <?php
        //入力制御される明細行、または未来日だが種別:出勤のデータが登録済みである明細行からの場合、編集不可
        $editable = ($inputControl === "0" && !$meisaiFormData['hidSelectedIsFutureWorking']);
        ?>
        <table id="insertTable_1">
            <tr>
                <td class="header-item-name base-color"><label>対象日</label></td>
                <td class="header-item-name base-color"><label>出勤</label></td>
                <td class="header-item-name base-color"><label>退勤</label></td>
                <?php if ($kintaiDetail[0]['交通費区分'] === "1" || $kintaiDetail[0]['交通費区分'] === "2"): ?>
                    <td class="header-item-name base-color"><label>自店交通費</label></td>
                <?php else: ?>
                    <td class="item-dummy"></td>
                <?php endif; ?>
                <td class="item-dummy"></td>
            </tr>
            <tr>
                <td class="header-value-targetDate">
                    <span><?= h($kintaiDetail[0]['年月日'] . '（' . DateTimeUtility::getWeekdayAbbr(date_create($kintaiDetail[0]['年月日'])) . '）') ?></span>
                </td>
                <td id="workStartTime" class="header-value-workStartTime">
                    <span><?= h($kintaiDetail[0]['出勤時間']) ?></span>
                </td>
                <td id="workEndTime" class="header-value-workEndTime">
                    <span><?= h($kintaiDetail[0]['退勤時間']) ?></span>
                </td>
                <?php if ($kintaiDetail[0]['交通費区分'] === "1" || $kintaiDetail[0]['交通費区分'] === "2"): ?>
                    <td class="header-value-trafficCost">
                        <?php if ($editable): ?>
                            <?= $this->AspitFood->text('trafficCost', 5, ['class' => 'numeric-6', 'val' => number_format($kintaiDetail[0]['自店交通費'], 0)]); ?>円
                            <input type="hidden" name="hidTrafficCost" id="hidTrafficCost"
                                value="<?= h(str_replace(',', '', number_format($kintaiDetail[0]['自店交通費'], 0))) ?>" />
                            <input type="hidden" name="hidTrafficCostDefault"
                                id="hidTrafficCostDefault"
                                value="<?= h(number_format($kintaiDetail[0]['自店交通費'], 0)) ?>" />
                            <input type="hidden" name="hidTrafficCostModifyFlg"
                                id="hidTrafficCostModifyFlg"
                                value="<?= h($kintaiDetail[0]['交通費変更ﾌﾗｸﾞ']) ?>" />
                        <?php else: ?>
                            <span><?= h(number_format($kintaiDetail[0]['交通費'], 0)) ?></span>円
                        <?php endif; ?>
                    </td>
                <?php else: ?>
                    <td class="item-dummy"></td>
                <?php endif; ?>
                <td class="item-dummy"></td>
            </tr>
            <tr>
                <td class="header-item-name base-color" colspan="3"><label>所属店舗名</label></td>
                <td class="header-item-name base-color" colspan="2"><label>所属部署名</label></td>
                <td class="header-item-name base-color"><label>従業員コード</label></td>
                <td class="header-item-name base-color"><label>従業員名</label></td>
            </tr>
            <tr>
                <td class="header-value-tenpoName" colspan="3">
                    <span><?= h($kintaiDetail[0]['店舗名称']) ?></span>
                </td>
                <td class="header-value-bushoName" colspan="2">
                    <span><?= h($kintaiDetail[0]['部署名称']) ?></span>
                </td>
                <td class="header-value-employeeCode">
                    <span><?= h($kintaiDetail[0]['表示用社員CD']) ?></span>
                </td>
                <td class="header-value-employeeName">
                    <span><?= h($kintaiDetail[0]['氏名']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="header-item-name base-color" colspan="3"><label>管理区分1</label></td>
                <td class="header-item-name base-color" colspan="2"><label>管理区分2</label></td>
                <td class="header-item-name base-color" colspan="2"><label>管理区分3</label></td>
            </tr>
            <tr>
                <td colspan="3" class="header-value-kanriKubun">
                    <span><?= h($kintaiDetail[0]['管理区分名称1']) ?></span>
                </td>
                <td colspan="2" class="header-value-kanriKubun">
                    <span><?= h($kintaiDetail[0]['管理区分名称2']) ?></span>
                </td>
                <td colspan="2" class="header-value-kanriKubun">
                    <span><?= h($kintaiDetail[0]['管理区分名称3']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="header-item-name base-color" colspan="7"><label>備考</label></td>
            </tr>
            <tr>
                <td colspan="7" class="header-value-remarks">
                    <span><?= h($kintaiDetail[0]['備考']) ?></span>
                </td>
            </tr>
        </table>
        <div class="criteria-tab-area flexbox-space-between">
            <div id="criteriaTab_1" class="criteria-tab-item criteria-tab-item-on">応援</div>
            <?php if ($kintaiDetail[0]['遅刻早退計算区分'] !== "0" && $kintaiDetail[0]['分類'] === Tbf050Dao::BUNRUI_LATE_EARLY): ?>
                <div id="criteriaTab_2" class="criteria-tab-item criteria-tab-item-off">遅刻早退</div>
            <?php endif; ?>
            <?php if ($kintaiDetail[0]['調整人件費使用数'] !== "0"): ?>
                <div id="criteriaTab_3" class="criteria-tab-item criteria-tab-item-off">調整人件費</div>
            <?php endif; ?>
            <div class="criteria-tab-after"></div>
        </div>
        <div class="criteria-tab-content" id="criteriaTabContent_1">
            <table id="insertTable_2" class="detail-table">
                <thead>
                    <tr>
                        <td class="header-item-name base-color"><label>応援先店舗名</label></td>
                        <td class="header-item-name base-color"><label>応援先部署名</label></td>
                        <td class="header-item-name base-color"><label>開始時刻</label></td>
                        <td class="header-item-name base-color"><label>終了時刻</label></td>
                        <td class="header-item-name base-color"><label>応援交通費</label></td>
                        <?php for ($i = 1; $i <= $meisaiFormData['countNumber']; $i++): ?>
                            <td class="header-item-name base-color">
                                <label><?= h($meisaiFormData['countName' . $i]) ?></label>
                                <?= $this->AspitFood->hidden('ouenCountName' . $i, ['val' => h($meisaiFormData['countName' . $i])]); ?>
                            </td>
                        <?php endfor; ?>
                        <?php if ($editable): ?>
                            <td class="header-item-name base-color"><label>クリア</label></td>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $bushoCreatedList = []; ?>
                    <?php foreach ($kintaiDetail as $key => $row): ?>
                        <tr>
                            <?php if ($editable): ?>
                                <td class="ouenSakiTenpo ouen-value-ouenSakiTenpo">
                                    <?= $this->AspitFood->select('ouenSakiTenpo_' . $key, $ouenSakiTenpoList, ['val' => $row['応援先店舗CD'], 'class' => 'width-full ouen-saki-tenpo']) ?>
                                </td>
                                <td class="ouenSakiBusho ouen-value-ouenSakiBusho">
                                    <?= $this->AspitFood->select('ouenSakiBusho_' . $key, [], ['class' => 'width-full ouen-saki-busho']) ?>
                                    <?php $bushoPkey = str_pad($row['応援先店舗CD'], 4, '0', STR_PAD_LEFT) . str_pad($row['応援先部署CD'], 4, '0', STR_PAD_LEFT); ?>
                                    <?php if (!in_array($bushoPkey, $bushoCreatedList)): ?>
                                        <?= $this->AspitFood->hidden('ouenSakiBushoCode_' . h($row['応援先店舗CD']), ['id' => 'ouenSakiBushoCode_' . h($key), 'value' => $row['応援先部署CD'], 'data-id' => h($key)]) ?>
                                        <?= $this->AspitFood->hidden('ouenSakiBushoName_' . h($row['応援先店舗CD']), ['id' => 'ouenSakiBushoName_' . h($key), 'value' => $row['応援部署名称']]) ?>
                                        <?php $bushoCreatedList[] = $bushoPkey; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="ouenStartTime ouen-value-ouenStartTime">
                                    <?= $this->AspitFood->text('ouenStartTime_' . $key, 5, ['class' => 'numeric-5', 'val' => $row['応援開始時間']]); ?>
                                </td>
                                <td class="ouenEndTime ouen-value-ouenEndTime">
                                    <?= $this->AspitFood->text('ouenEndTime_' . $key, 5, ['class' => 'numeric-5', 'val' => $row['応援終了時間']]); ?>
                                </td>
                                <td class="ouen-value-ouenTrafficCost">
                                    <span class="ouenTrafficCost">
                                        <?php if ($this->isTablet()): ?>
                                            <div id="ouenTrafficCost_<?= $key ?>"
                                                class="numeric-6 number-text number11 displayOuenTrafficCost"><?= h(number_format($row['応援交通費'], 0)) ?>
                                            </div>
                                        <?php else: ?>
                                            <?= $this->AspitFood->text('ouenTrafficCost_' . $key, 5, ['class' => 'numeric-6', 'val' => number_format($row['応援交通費'], 0)]); ?>
                                        <?php endif; ?>
                                        <input type="hidden" name="hidOuenTrafficCost_<?= $key ?>" id="hidOuenTrafficCost_<?= $key ?>"
                                            value="<?= h(str_replace(',', '', number_format($row['応援交通費'], 0))) ?>" />
                                        円 交通費負担：
                                    </span>
                                    <span>
                                        <?= $this->AspitFood->radio('ouenTrafficCostPayment_' . $key, ['0' => '応援元', '1' => '応援先'], ['class' => 'ouen-trafficCost-payment', 'val' => $row['交通費支払元']]); ?>
                                        <input type="hidden" name="hidOuenTrafficCostPayment_<?= $key ?>"
                                            id="hidOuenTrafficCostPayment_<?= $key ?>"
                                            value="<?= h($row['交通費支払元']) ?>" />
                                    </span>
                                    <span>
                                        <input type="hidden" name="hidOuenTrafficCostModifyFlg_<?= $key ?>"
                                            id="hidOuenTrafficCostModifyFlg_<?= $key ?>"
                                            value="<?= h($row['応援交通費変更フラグ']) ?>" />
                                        <input type="hidden" name="hidOuenTrafficCostDefault_<?= $key ?>"
                                            id="hidOuenTrafficCostDefault_<?= $key ?>"
                                            value="<?= h($row['応援交通費'], 0) ?>" />
                                        <input type="hidden" name="hidOuenTrafficCostPaymentDefault_<?= $key ?>"
                                            id="hidOuenTrafficCostPaymentDefault_<?= $key ?>"
                                            value="<?= h($row['交通費支払元']) ?>" />
                                    </span>
                                </td>
                                <?php for ($i = 1; $i <= $meisaiFormData['countNumber']; $i++): ?>
                                    <td class="countItem ouen-value-count">
                                        <?php if ($row['ｶｳﾝﾄ' . $i] === "0"): ?>
                                            <?= $this->AspitFood->text('ouenCount' . $i . '_' . $key, 2, ['class' => 'numeric-2 input-ouenCount', 'val' => '']); ?>
                                        <?php else: ?>
                                            <?= $this->AspitFood->text('ouenCount' . $i . '_' . $key, 2, ['class' => 'numeric-2 input-ouenCount', 'val' => $row['ｶｳﾝﾄ' . $i]]); ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                                <td class="clear-button ouen-value-clear">
                                    <div class="reset-criteria-button text-button clear">
                                        クリア
                                    </div>
                                </td>
                            <?php else: ?>
                                <td class="ouen-value-ouenSakiTenpo">
                                    <span><?= h($row['応援店舗名称']) ?></span>
                                </td>
                                <td class="ouen-value-ouenSakiBusho">
                                    <span><?= h($row['応援部署名称']) ?></span>
                                </td>
                                <td class="ouen-value-ouenStartTime">
                                    <span><?= h($row['応援開始時間']) ?></span>
                                </td>
                                <td class="ouen-value-ouenEndTime">
                                    <span><?= h($row['応援終了時間']) ?></span>
                                </td>
                                <td class="ouen-value-ouenTrafficCost">
                                    <?php if ($row['応援先店舗CD'] !== "0"): ?>
                                        <span><?= h(number_format($row['応援交通費_実績'], 0)) ?></span>
                                        円 交通費負担：
                                        <?php if ($row['交通費支払元_実績'] === "0"): ?>
                                            <span>応援元</span>
                                        <?php else: ?>
                                            <span>応援先</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <?php for ($i = 1; $i <= $meisaiFormData['countNumber']; $i++): ?>
                                    <td class="ouen-value-count">
                                        <?php if ($row['応援先店舗CD'] !== "0"): ?>
                                            <?php if ($row['ｶｳﾝﾄ' . $i] === "0"): ?>
                                                <span></span>
                                            <?php else: ?>
                                                <span><?= h($row['ｶｳﾝﾄ' . $i]) ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                            <?php endif; ?>
                            <input type="hidden" name="ouenSakiBushoDefault_<?= $key ?>"
                                id="ouenSakiBushoDefault_<?= $key ?>" value="<?= h($row['応援先部署CD']); ?>" />
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($editable): ?>
                <div class="flexbox-space-between">
                    <div>
                        <div id="actionRowInsert" class="reset-criteria-button text-button">
                            応援先追加
                        </div>
                    </div>
                    <div></div>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($kintaiDetail[0]['遅刻早退計算区分'] !== "0" && $kintaiDetail[0]['分類'] === Tbf050Dao::BUNRUI_LATE_EARLY): ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_2">
                <div>
                    <span id="view03MessageText1">勤務区分が「遅刻早退」の場合のみ、このタブの内容を変更できます</span>
                </div>
                <table id="insertTable_3">
                    <tr>
                        <td class="header-item-name base-color"><label>遅刻早退時間</label></td>
                        <td class="lateEarly-value-hour-minute">
                            <div>
                                <?php $minute = sprintf('%02d', ceil(bcmul(substr(explode('.', $kintaiDetail[0]['遅刻早退時間'])[1], 0, 2), '0.6', 1))) ?>
                                <?php if ($editable): ?>
                                    <?= $this->AspitFood->text('lateEarly_Hour', 2, ['class' => 'numeric-4', 'val' => floor($kintaiDetail[0]['遅刻早退時間'])]); ?> 時間
                                    <?= $this->AspitFood->text('lateEarly_Minute', 2, ['class' => 'numeric-4', 'val' => $minute]); ?> 分
                                <?php else: ?>
                                    <span><?= h(floor($kintaiDetail[0]['遅刻早退時間'])) ?></span>時間
                                    <span><?= h($minute) ?></span>分
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                </table>
                <?php if ($editable): ?>
                    <div id="actionLateEarlyRecalculation" class="request-action-button text-button">
                        遅刻早退再計算
                    </div>
                <?php endif; ?>
                <div class="line-space">
                    <span id="view03MessageText2">遅刻早退再計算処理は、勤務設定またはシフトの時間をもとに、出退勤の時刻から遅刻早退の時間を計算します</span>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($kintaiDetail[0]['調整人件費使用数'] !== "0"): ?>
            <div class="criteria-tab-content display-none" id="criteriaTabContent_3">
                <table id="insertTable_4" class="detail-table">
                    <thead>
                        <tr>
                            <td class="header-item-name base-color"><label>項目名</label></td>
                            <td class="header-item-name base-color"><label>金額</label></td>
                            <td class="header-item-name base-color"><label>区分</label></td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 1; $i <= $kintaiDetail[0]['調整人件費使用数']; $i++): ?>
                            <tr>
                                <td class="header-item-name base-color">
                                    <label><?= h($kintaiDetail[0]['調整人件費' . $i . '名称']) ?></label>
                                    <?= $this->AspitFood->hidden('personnelExpensesName' . $i, ['val' => h($kintaiDetail[0]['調整人件費' . $i . '名称'])]); ?>
                                </td>
                                <td class="personnelExpenses adjust-value-personnelExpenses">
                                    <?php if ($editable): ?>
                                        <?php if ($this->isTablet()): ?>
                                            <div id="personnelExpenses<?= $i ?>"
                                                class="numeric-6 input-personnelExpenses number-text number11"><?= h(number_format($kintaiDetail[0]['調整金額' . $i], 0)) ?>
                                            </div>
                                        <?php else: ?>
                                            <?= $this->AspitFood->text('personnelExpenses' . $i, 5, ['class' => 'numeric-6 input-personnelExpenses', 'val' => number_format($kintaiDetail[0]['調整金額' . $i], 0)]); ?>
                                        <?php endif; ?>
                                        <input type="hidden" name="hidPersonnelExpenses<?= $i ?>"
                                            id="hidPersonnelExpenses<?= $i ?>"
                                            value="<?= h($kintaiDetail[0]['調整金額' . $i]) ?>" />
                                    <?php else: ?>
                                        <span><?= h(number_format($kintaiDetail[0]['調整金額' . $i], 0)) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="adjust-value-personnelExpensesPayment">
                                    <?php if ($editable): ?>
                                        <?= $this->AspitFood->radio('personnelExpensesPayment' . $i, ['1' => '支払（＋）', '2' => '徴収（－）'], ['val' => $kintaiDetail[0]['支払徴収' . $i]]) ?>
                                    <?php else: ?>
                                        <?php if ($kintaiDetail[0]['支払徴収' . $i] === "1"): ?>
                                            <span>支払（＋）</span>
                                        <?php else: ?>
                                            <span>徴収（－）</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                <div id="actionOutputKintaiReport" class="request-action-button text-button">
                    勤怠一覧出力
                </div>
                <div class="line-space">
                    <span id="view03MessageText3">勤怠一覧出力を押すと、表示している従業員の月度の勤怠一覧を出力します</span>
                </div>
            </div>
        <?php endif; ?>
        <div class="flexbox-center line-space">
            <?php if ($editable): ?>
                <div id="actionTemporarilySave" class="request-action-button text-button">
                    一時保存
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>

    <?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
    <input type="hidden" name="fileName" id="fileName">
    <input type="hidden" name="isFileServer" id="isFileServer">
    <?= $this->Form->end(); ?>

    <table id="ouenDataTemplateTable" class="display-none">
        <tbody>
            <tr>
                <td class="ouenSakiTenpo ouen-value-ouenSakiTenpo">
                    <?= $this->AspitFood->select('ouenSakiTenpo', $ouenSakiTenpoList, ['class' => 'width-full ouen-saki-tenpo']) ?>
                </td>
                <td class="ouenSakiBusho ouen-value-ouenSakiBusho">
                    <?= $this->AspitFood->select('ouenSakiBusho', [], ['class' => 'width-full ouen-saki-busho']) ?>
                </td>
                <td class="ouenStartTime ouen-value-ouenStartTime">
                    <?= $this->AspitFood->text('ouenStartTime', 5, ['class' => 'numeric-5 ouen-start-time']); ?>
                </td>
                <td class="ouenEndTime ouen-value-ouenEndTime">
                    <?= $this->AspitFood->text('ouenEndTime', 5, ['class' => 'numeric-5 ouen-end-time']); ?>
                </td>

                <td class="ouen-value-ouenTrafficCost">
                    <span class="ouenTrafficCost">
                        <?php if ($this->isTablet()): ?>
                            <div id="ouenTrafficCost" class="numeric-6 number-text number11 ouen-trafficCost displayOuenTrafficCost">0</div>
                        <?php else: ?>
                            <?= $this->AspitFood->text('ouenTrafficCost', 5, ['class' => 'numeric-6 ouen-trafficCost']); ?>
                        <?php endif; ?>
                        <input type="hidden" name="hidOuenTrafficCost" id="hidOuenTrafficCost" class="hid-ouen-trafficCost" value="" />
                        円 交通費負担：
                    </span>
                    <span>
                        <?= $this->AspitFood->radio('ouenTrafficCostPayment', ['0' => '応援元', '1' => '応援先'], ['class' => 'ouen-trafficCost-payment']); ?>
                        <input type="hidden" name="hidOuenTrafficCostPayment" id="hidOuenTrafficCostPayment"
                            class="hid-ouen-trafficCost-payment" value="" />
                    </span>
                    <span>
                        <input type="hidden" name="hidOuenTrafficCostDefault" id="hidOuenTrafficCostDefault"
                            class="hid-ouen-trafficCost-default"
                            value="" />
                        <input type="hidden" name="hidOuenTrafficCostPaymentDefault" id="hidOuenTrafficCostPaymentDefault"
                            class="hid-ouen-trafficCost-payment-default" value="" />
                    </span>
                </td>
                <?php for ($i = 1; $i <= $meisaiFormData['countNumber']; $i++): ?>
                    <td class="countItem ouen-value-count">
                        <?= $this->AspitFood->text('ouenCount' . $i, 2, ['class' => 'numeric-2 input-ouenCount ouenCount' . $i]); ?>
                    </td>
                <?php endfor; ?>
                <td class="clear-button ouen-value-clear">
                    <div class="reset-criteria-button text-button clear">
                        クリア
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>