<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var string        $resultCode
 * @var array         $selectBox
 * @var array         $radioButton
 * @var array         $automaticSelectionList
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 * @version  Rev 23.9.11  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
?>
<div class="layer-search">
    <div class="flexbox-space-between">
        <div class="title-main">有休付与パターン設定</div>
        <div>
            <div id="actionCloseLayer_loadLayerTimeRecorderInputControl"
                 class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>

    <div id="messageContainer_loadLayerPaidHolidayPatternSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerPaidHolidayPatternSetting" class="notice-message"></span>
        </div>
    </div>

    <div id="resultContainer_loadLayerPaidHolidayPatternSetting">
        <?php if ($resultCode === CODE_SUCCESSFUL): ?>
            <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerPaidHolidayPatternSetting', 'type' => 'post']); ?>

            <table id="titleTable_loadLayerPaidHolidayPatternSetting" class="border-table">
                <?php if (isset($radioButton['企業基本設定'])): ?>
                    <tr>
                        <td class="table-cell-center" colspan="4">
                            <?= $this->AspitFood->radio('kigyoSettingKubun', $radioButton['企業基本設定'], ['val' => $requestData['企業設定区分']]); ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('kigyoSettingKubun', ['value' => $requestData['企業設定区分']]) ?>
                <?php endif ?>
                <?php if ($requestData['有給ﾊﾟﾀｰﾝCD'] !== '-2'): ?>
                    <tr id="patternTitleRow_loadLayerPaidHolidayPatternSetting">
                        <td class="table-cell-center base-color" id="labelPatternCode_loadLayerPaidHolidayPatternSetting">パターンコード</td>
                        <td id="patternCode_loadLayerPaidHolidayPatternSetting">
                            <?php if ($requestData['モード'] === '2'): ?>
                                <?= h($requestData['有給ﾊﾟﾀｰﾝCD']) ?>
                                <?= $this->AspitFood->hidden('patternCode', ['value' => $requestData['有給ﾊﾟﾀｰﾝCD']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->text('patternCode', 2, ['class' => 'numeric-4', 'value' => $requestData['有給ﾊﾟﾀｰﾝCD']]); ?>
                            <?php endif ?>
                        </td>
                        <td class="table-cell-center base-color" id="labelPatternName_loadLayerPaidHolidayPatternSetting">パターン名</td>
                        <td id="patternName_loadLayerPaidHolidayPatternSetting">
                            <?= $this->AspitFood->text('patternName', 50, ['value' => $requestData['有給ﾊﾟﾀｰﾝ名称']]); ?>
                            (全角２５文字まで)
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td class="table-cell-center base-color"><?= h($requestData['企業設定区分対象']) ?>企業基本設定</td>
                        <?= $this->AspitFood->hidden('patternCode', ['value' => $requestData['有給ﾊﾟﾀｰﾝCD']]) ?>
                    </tr>
                <?php endif ?>
            </table>
            <br><br>

            <table id="detailTable_loadLayerPaidHolidayPatternSetting" class="border-table">
                <tr>
                    <td class="table-cell-center base-color">
                        <label class="description">
                            初回付与日
                            <input type="hidden" class="id" value="description_firstAddDayKubun">
                        </label>

                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('firstAddDayKubun', ['1' => '入社日', '2' => '入社日＋半年後', '3' => '基準日'], ['val' => $requestData['初回付与日区分']]); ?>
                        （
                        <?= $this->AspitFood->select('firstAddDayKubun-baseDateMonth', $selectBox['Month'], ['val' => substr($requestData['有給付与基準日_1'], 0, 2)]); ?>
                        月　
                        <?= $this->AspitFood->select('firstAddDayKubun-baseDateDay', $selectBox['Day'], ['val' => substr($requestData['有給付与基準日_1'], -2)]); ?>
                        日）
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">２回目以降付与日</td>
                    <td colspan="7">
                        <div id="divOtherAddDayKubun-1" class="display-none">
                            <?= $this->AspitFood->radio('otherAddDayKubun-1', ['1' => '入社日', '2' => '入社月度開始日', '3' => '基準日'], ['val' => $requestData['二回目以降付与日区分']]); ?>
                            （
                            <?= $this->AspitFood->select('otherAddDayKubun-baseDateMonth', $selectBox['Month'], ['val' => substr($requestData['有給付与基準日_2'], 0, 2)]); ?>
                            月　
                            <?= $this->AspitFood->select('otherAddDayKubun-baseDateDay', $selectBox['Day'], ['val' => substr($requestData['有給付与基準日_2'], -2)]); ?>
                            日）
                        </div>
                        <div id="divOtherAddDayKubun-2" class="display-none">
                            <?= $this->AspitFood->radio('otherAddDayKubun-2', ['1' => '入社日＋半年後', '2' => '入社日＋半年後の月度開始日'], ['val' => $requestData['二回目以降付与日区分'] > '2' ? '1' : $requestData['二回目以降付与日区分']]); ?>
                        </div>
                        <div id="divOtherAddDayKubun-3" class="display-none">
                            <label id="otherAddDayKubun-3">初回付与日にて設定の基準日</label>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        <label class="description">
                            付与パターン
                            <input type="hidden" class="id" value="description_addPattern">
                        </label>
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('addPattern', ['0' => '入力値での付与', '1' => '所定労働日数より自動選択'], ['val' => $requestData['自動選択ﾌﾗｸﾞ']]); ?>
                        <label><?= $this->AspitFood->checkbox('workRate', ['checked' => $requestData['出勤率加味ﾌﾗｸﾞ']]); ?>出勤率を加味する(８割)</label>
                    </td>
                </tr>
                <tr>
                    <td rowspan="9" class="table-cell-center base-color" id="labelAddDayCount_loadLayerPaidHolidayPatternSetting">
                        付与日数
                    </td>
                    <td colspan="2" class="table-cell-center base-color">
                        入力値での付与
                    </td>
                    <td colspan="5" class="table-cell-center base-color">
                        所定労働日数より自動選択
                    </td>
                </tr>
                <tr>
                    <td colspan="2"></td>
                    <td class="label-work-days">48日～72日</td>
                    <td class="label-work-days">73日～120日</td>
                    <td class="label-work-days">121日～168日</td>
                    <td class="label-work-days">169日～216日</td>
                    <td class="label-work-days">217日～</td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color" id="labelAddDayCount-1">
                        初回
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-1', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数1']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-1', 2, ['class' => 'numeric-4', 'value' => $row['付与日数1']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-1', 2, ['class' => 'numeric-4', 'value' => $row['付与日数1']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-1', 2, ['class' => 'numeric-4', 'value' => $row['付与日数1']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-1', 2, ['class' => 'numeric-4', 'value' => $row['付与日数1']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-1', 2, ['class' => 'numeric-4', 'value' => $row['付与日数1']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        ２回目
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-2', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数2']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-2', 2, ['class' => 'numeric-4', 'value' => $row['付与日数2']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-2', 2, ['class' => 'numeric-4', 'value' => $row['付与日数2']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-2', 2, ['class' => 'numeric-4', 'value' => $row['付与日数2']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-2', 2, ['class' => 'numeric-4', 'value' => $row['付与日数2']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-2', 2, ['class' => 'numeric-4', 'value' => $row['付与日数2']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        ３回目
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-3', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数3']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-3', 2, ['class' => 'numeric-4', 'value' => $row['付与日数3']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-3', 2, ['class' => 'numeric-4', 'value' => $row['付与日数3']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-3', 2, ['class' => 'numeric-4', 'value' => $row['付与日数3']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-3', 2, ['class' => 'numeric-4', 'value' => $row['付与日数3']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-3', 2, ['class' => 'numeric-4', 'value' => $row['付与日数3']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        ４回目
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-4', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数4']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-4', 2, ['class' => 'numeric-4', 'value' => $row['付与日数4']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-4', 2, ['class' => 'numeric-4', 'value' => $row['付与日数4']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-4', 2, ['class' => 'numeric-4', 'value' => $row['付与日数4']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-4', 2, ['class' => 'numeric-4', 'value' => $row['付与日数4']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-4', 2, ['class' => 'numeric-4', 'value' => $row['付与日数4']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        ５回目
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-5', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数5']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-5', 2, ['class' => 'numeric-4', 'value' => $row['付与日数5']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-5', 2, ['class' => 'numeric-4', 'value' => $row['付与日数5']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-5', 2, ['class' => 'numeric-4', 'value' => $row['付与日数5']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-5', 2, ['class' => 'numeric-4', 'value' => $row['付与日数5']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-5', 2, ['class' => 'numeric-4', 'value' => $row['付与日数5']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        ６回目
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-6', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数6']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-6', 2, ['class' => 'numeric-4', 'value' => $row['付与日数6']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-6', 2, ['class' => 'numeric-4', 'value' => $row['付与日数6']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-6', 2, ['class' => 'numeric-4', 'value' => $row['付与日数6']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-6', 2, ['class' => 'numeric-4', 'value' => $row['付与日数6']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-6', 2, ['class' => 'numeric-4', 'value' => $row['付与日数6']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-center base-color">
                        ７回目以降
                    </td>
                    <td>
                        <?= $this->AspitFood->text('addDayCount-7', 2, ['class' => 'numeric-4', 'value' => $requestData['付与日数7']]); ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '48'): ?>
                                <?= $this->AspitFood->text('addDayCountBy48Days-7', 2, ['class' => 'numeric-4', 'value' => $row['付与日数7']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '73'): ?>
                                <?= $this->AspitFood->text('addDayCountBy73Days-7', 2, ['class' => 'numeric-4', 'value' => $row['付与日数7']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '121'): ?>
                                <?= $this->AspitFood->text('addDayCountBy121Days-7', 2, ['class' => 'numeric-4', 'value' => $row['付与日数7']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '169'): ?>
                                <?= $this->AspitFood->text('addDayCountBy169Days-7', 2, ['class' => 'numeric-4', 'value' => $row['付与日数7']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                    <td>
                        <?php foreach ($automaticSelectionList as $key => $row): ?>
                            <?php if ($row['所定労働日数'] === '217'): ?>
                                <?= $this->AspitFood->text('addDayCountBy217Days-7', 2, ['class' => 'numeric-4', 'value' => $row['付与日数7']]); ?>
                            <?php endif ?>
                        <?php endforeach; ?>
                        　日
                    </td>
                </tr>
            </table>

            <?= $this->Form->end(); ?>
        <?php endif; ?>
        <br><br>

        <div class="flexbox-flex-end">
            <div class="text-button command-important command-button display-none"
                 id="duplicate_loadLayerPaidHolidayPatternSetting">
                複写
            </div>
            <div class="text-button command-important command-button display-none"
                 id="delete_loadLayerPaidHolidayPatternSetting">
                削除
            </div>
            <div class="text-button command-important command-button" id="update_loadLayerPaidHolidayPatternSetting">
                更新
            </div>
        </div>
    </div>

    <?= $this->AspitFood->hidden('mode_loadLayerPaidHolidayPatternSetting', ['value' => $requestData['モード']]) ?>
    <?= $this->AspitFood->hidden('forCheckYear', ['value' => '2001']) ?>

</div>
