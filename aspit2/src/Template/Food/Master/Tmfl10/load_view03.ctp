<?php

//インポート
use App\Common\Utility\datetimeUtility;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]                 $rebateSettings
 * @var mixed[]                 $rebateSettingsHeaderData
 * @var mixed[]                 $resultMessage
 */
?>
<div id="view03LayerContainer" class="layout-tanka-exist layout-tanka-not-exist">
    <div class="flexbox-space-between">
        <div class="title-main">割戻設定</div>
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
    <?= $this->Form->create(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>

    <input type="hidden" id="rowCount_insertTable" name="rowCount_insertTable"
           value="<?= h(COUNT($rebateSettings)); ?>"/>
    <input type="hidden" id="shiiresakiCode_insertTable" name="shiiresakiCode_insertTable"
           value="<?= h($rebateSettingsHeaderData['shiiresakiCode']); ?>"/>
    <input type="hidden" id="daibunruiCode_insertTable" name="daibunruiCode_insertTable"
           value="<?= h($rebateSettingsHeaderData['daibunruiCode']); ?>"/>
    <input type="hidden" id="kigyoShokuzaiCode_insertTable" name="kigyoShokuzaiCode_insertTable"
           value="<?= h($rebateSettingsHeaderData['kigyoShokuzaiCode']); ?>"/>
    <input type="hidden" id="gyoshaShokuzaiCode_insertTable" name="gyoshaShokuzaiCode_insertTable"
           value="<?= h($rebateSettingsHeaderData['gyoshaShokuzaiCode']); ?>"/>
    <input type="hidden" id="settingUnit_insertTable" name="settingUnit_insertTable"
           value="<?= h($rebateSettingsHeaderData['settingUnit']); ?>"/>


    <div id="view03Meisai">
        <?php if ($resultMessage == ""): ?>
            <table id="rebateInfoHeaderTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">
                        <label for="view03_headerName">
                            <?= h(($rebateSettingsHeaderData['settingUnit'] == "1" ? "仕入先" :
                                ($rebateSettingsHeaderData['settingUnit'] == "2" ? "大分類" :
                                    "食材"))) ?>
                        </label>
                    </td>
                    <td class="cell-criteria-field">
                        <?= h(($rebateSettingsHeaderData['settingUnit'] == "1" ? $rebateSettingsHeaderData['shiiresakiName'] :
                            ($rebateSettingsHeaderData['settingUnit'] == "2" ? $rebateSettingsHeaderData['daibunruiName'] :
                                $rebateSettingsHeaderData['kigyoShokuzaiName'] . (!empty($rebateSettingsHeaderData["kikaku"]) ? "【" . $rebateSettingsHeaderData['kikaku'] . "】" : "")))) ?>
                    </td>
                </tr>
                <?php /* 食材の場合は新単価開始日を表示する */ ?>
                <?php if ($rebateSettingsHeaderData['settingUnit'] == "3" && $rebateSettingsHeaderData['newTankaStartDate'] !== "9999/99/99"): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>新単価開始日</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= h($rebateSettingsHeaderData['newTankaStartDate']) ?>
                            (<?= h(DateTimeUtility::getWeekdayAbbr(DateTime::createFromFormat('Y/m/d',$rebateSettingsHeaderData['newTankaStartDate']))) ?>)
                        </td>
                    </tr>
                <?php endif ?>
            </table>
            <div class="flexbox-space-between">
                <div class="flexbox-flex-start">
                    <div id="actionResetInsert" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>入力リセット
                        <input type="hidden" name="key" value="<?= h($rebateSettingsHeaderData['key']) ?>"/>
                    </div>
                </div>
                <?php if ($rebateSettingsHeaderData["settingUnit"] !== "1"): ?>
                    <div class="flexbox-flex-end">
                        <div id="upperSettingToggle" class="toggle-criteria-button text-button">
                            <span id="actionUpperSettingToggleSymbol" class="toggle-symbol">▲</span>
                            <span id="upperSettingToggleText">上位設定を閉じる</span>
                        </div>
                    </div>
                <?php endif ?>
            </div>
            <table id="insertTable" class="detail-table">
                <thead>
                <tr class="base-column">
                    <td rowspan="2">設定<br/>単位</td>
                    <td rowspan="2">割戻設定</td>
                    <td colspan="2" class="tanka-column">割戻前単価 (税抜)</td>
                    <td colspan="2" class="tanka-column">割戻後単価 (税抜)</td>
                    <td rowspan="2">適用開始日</td>
                    <td rowspan="2">適用終了日</td>
                    <td rowspan="2">削除</td>
                    <td class="description validSetting-column" rowspan="2">
                        有効<br/>設定
                        <input type="hidden" class="id" value="description_validSetting">
                    </td>
                </tr>
                <tr class="tanka-column">
                    <td>現単価</td>
                    <td>新単価</td>
                    <td>現単価<br/><?= h(($rebateSettingsHeaderData['displayRebateRate'] == 1 ? "(割戻率%)" : "")) ?></td>
                    <td>新単価<br/><?= h(($rebateSettingsHeaderData['displayRebateRate'] == 1 ? "(割戻率%)" : "")) ?></td>
                </tr>
                </thead>
                <tbody id="body_Meisai_detailLayer">
                <?php foreach ($rebateSettings as $key => $row): ?>

                    <?php $blnUpperSettingFlg = ($rebateSettingsHeaderData['settingUnit'] !== $row['設定単位']) ?>

                    <tr class="<?= ($blnUpperSettingFlg ? "upperSettingRow" : "") ?>">
                        <td class="criteria-cell-label">
                            <span class="setting-unit-name"></span>
                        </td>
                        <td>
                            <?php if (!$blnUpperSettingFlg): ?>
                                <input type="text" name="rebateSettingValue_<?= h($key) ?>"
                                       id="rebateSettingValue_<?= h($key) ?>"
                                       class="rebate-setting-value-area rebate-setting-value numeric-7" maxlength="7"
                                       title="割戻設定" value="<?= h(($row['価格'] !== "" ? $row['価格'] - 0 : "")) ?>"/>
                                <?= $this->Form->select("rebateSetting_yenOrPercent_" . $key, ["1" => "%引き", "2" => "円引き"],
                                    ["id" => "rebateSetting_yenOrPercent_" . $key, "class" => "rebate-setting-value-area rebate-setting-yen-or-percent", "value" => h($row["価格設定"])]); ?>
                            <?php else: ?>
                                <?= h($row["価格設定"] === '1' ? number_format($row['価格'],1).'%引き' : ($row["価格設定"] === '2' ? number_format($row['価格'],2).'円引き' : '')) ?>
                                <input type="hidden" name="rebateSettingValue_<?= h($key) ?>"
                                       id="rebateSettingValue_<?= h($key) ?>"
                                       class="rebate-setting-value-area rebate-setting-value"
                                       value="<?= h($row['価格']) ?>"/>
                                <input type="hidden" class="rebate-setting-yen-or-percent"
                                       value="<?= h(($row['価格設定'] !== "" ? $row['価格設定'] - 0 : "")); ?>"/>
                            <?php endif ?>
                            <input type="hidden" class="honbu-old-tanka"
                                   value="<?= h($rebateSettingsHeaderData['honbuOldTanka']); ?>"/>
                            <input type="hidden" class="honbu-new-tanka"
                                   value="<?= h($rebateSettingsHeaderData['honbuNewTanka']); ?>"/>
                            <input type="hidden" class="new-tanka-start-date"
                                   value="<?= h($rebateSettingsHeaderData['newTankaStartDate']); ?>"/>
                            <input type="hidden" class="setting-unit" value="<?= h($row['設定単位']); ?>"/>
                            <?= $this->Form->hidden("rowUpperSettingFlg_" . $key, ["value" => ($blnUpperSettingFlg ? "1" : "0"), "id" => "rowUpperSettingFlg_" . $key, "class" => "row-upper-setting-flg"]) ?>
                            <input type="hidden" class="rebate-tanka-digit"
                                   value="<?= h($rebateSettingsHeaderData['rebateTankaDigit']); ?>"/>
                            <input type="hidden" class="rebate-tanka-round-way"
                                   value="<?= h($rebateSettingsHeaderData['rebateTankaRoundWay']); ?>"/>
                        </td>
                        <td class="tanka-column">
                            <?= h(number_format($rebateSettingsHeaderData['honbuOldTanka'], 2)) ?>
                        </td>
                        <td class="tanka-column">
                            <?php if ($rebateSettingsHeaderData['newTankaStartDate'] != "9999/99/99"): ?>
                                <?= h(number_format($rebateSettingsHeaderData['honbuNewTanka'], 2)) ?>
                            <?php endif ?>
                        </td>
                        <td class="displayOldTankaAfterRebate tanka-column">
                        </td>
                        <td class="displayNewTankaAfterRebate tanka-column">
                        </td>
                        <td class="rebate-setting-layer-date">
                            <?php if (!$blnUpperSettingFlg): ?>
                                <?= $this->AspitFood->nengappi('dateRebateSettingStartDate_' . $key, 0, 0,
                                    ($row["開始日"] != "0000/00/00") ? $row["開始日"] : "", ['unlimitedYear' => true, 'prependBlank' => true, "class" => "date-rebate-setting-start-date",'withoutWeek'=>true]); ?>
                            <?php else: ?>
                                <?php if ($row["開始日"] != "0000/00/00"): ?>
                                    <?= h($row['開始日']) ?>
                                <?php endif ?>
                            <?php endif ?>
                        </td>
                        <td class="rebate-setting-layer-date">
                            <?php if (!$blnUpperSettingFlg): ?>
                                <?= $this->AspitFood->nengappi('dateRebateSettingEndDate_' . $key, 0, 0,
                                    ($row["終了日"] != "9999/99/99") ? $row["終了日"] : "", ['unlimitedYear' => true, 'prependBlank' => true, "class" => "date-rebate-setting-end-date",'withoutWeek'=>true]); ?>
                            <?php else: ?>
                                <?php if ($row["終了日"] != "9999/99/99"): ?>
                                    <?= h($row['終了日']) ?>
                                <?php endif ?>
                            <?php endif ?>
                        </td>
                        <td>
                            <?php if (!$blnUpperSettingFlg): ?>
                                <div id="actionRowDelete" class="request-action-button text-button">
                                    行削除
                                </div>
                            <?php endif ?>
                            <?= $this->Form->hidden("rowDeleteFlg_" . $key, ["value" => "0", "id" => "rowDeleteFlg_" . $key, "class" => "row-delete-flg"]) ?>
                        </td>
                        <td class="validSetting-column">
                            <?= h($row['有効設定']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="flexbox-space-between">
                <div class="flexbox-flex-start">
                    <div id="actionRowInsert" class="request-action-button text-button">
                        ＋ 行追加
                    </div>
                </div>
                <div class="flexbox-flex-end">
                    <div id="actionInsert" class="request-action-button text-button">
                        更新
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>
    <?= $this->Form->end(); ?>

    <table id="tableBaseAddRow" class="display-none">
        <tbody>
        <tr class="tr-base-add-row">
            <td class="criteria-cell-label">
                <span class="setting-unit-name"></span>
                <?= h($rebateSettingsHeaderData['settingUnitName']) ?>
            </td>
            <td>
                <input type="text" name="rebateSettingValue"
                       class="rebate-setting-value-area rebate-setting-value numeric-7" maxlength="7" title="割戻設定"
                       value=""/>
                <?= $this->Form->select("rebateSetting_yenOrPercent", ["1" => "%引き", "2" => "円引き"], ["class" => "rebate-setting-value-area rebate-setting-yen-or-percent"]); ?>
                <input type="hidden" class="honbu-old-tanka"
                       value="<?= h($rebateSettingsHeaderData['honbuOldTanka']); ?>"/>
                <input type="hidden" class="honbu-new-tanka"
                       value="<?= h($rebateSettingsHeaderData['honbuNewTanka']); ?>"/>
                <input type="hidden" class="new-tanka-start-date"
                       value="<?= h($rebateSettingsHeaderData['newTankaStartDate']); ?>"/>
                <input type="hidden" class="setting-unit" value="<?= h($rebateSettingsHeaderData['settingUnit']); ?>"/>
                <?= $this->Form->hidden("rowUpperSettingFlg", ["value" => "0", "class" => "row-upper-setting-flg"]) ?>
                <input type="hidden" class="rebate-tanka-digit"
                       value="<?= h($rebateSettingsHeaderData['rebateTankaDigit']); ?>"/>
                <input type="hidden" class="rebate-tanka-round-way"
                       value="<?= h($rebateSettingsHeaderData['rebateTankaRoundWay']); ?>"/>
            </td>
            <td class="tanka-column">
                <?= h(($rebateSettingsHeaderData['kigyoShokuzaiCode'] != "" ? number_format($rebateSettingsHeaderData['honbuOldTanka'], 2) : "")) ?>
            </td>
            <td class="tanka-column">
                <?php if ($rebateSettingsHeaderData['kigyoShokuzaiCode'] != "" && $rebateSettingsHeaderData["newTankaStartDate"] != "9999/99/99") { ?>
                    <?= h(number_format($rebateSettingsHeaderData["honbuNewTanka"], 2)) ?>
                <?php } ?>
            </td>
            <td class="displayOldTankaAfterRebate tanka-column">
            </td>
            <td class="displayNewTankaAfterRebate tanka-column">
            </td>
            <td class="rebate-setting-layer-date">
                <?= $this->AspitFood->nengappi('dateRebateSettingStartDate', 0, 0, '', ['unlimitedYear' => true, 'prependBlank' => true, "class" => "date-rebate-setting-start-date",'withoutWeek'=>true]); ?>
            </td>
            <td class="rebate-setting-layer-date">
                <?= $this->AspitFood->nengappi('dateRebateSettingEndDate', 0, 0, '', ['unlimitedYear' => true, 'prependBlank' => true, "class" => "date-rebate-setting-end-date",'withoutWeek'=>true]); ?>
            </td>
            <td>
                <div id="actionRowDelete" class="request-action-button text-button">
                    行削除
                </div>
                <?= $this->Form->hidden("rowDeleteFlg", ["value" => "0", "class" => "row-delete-flg"]) ?>
            </td>
            <td class="validSetting-column">
            </td>
        </tr>
        </tbody>
    </table>
</div>

<input type="hidden" id="resultMessage_View03" value="<?= h($resultMessage) ?>"/>
