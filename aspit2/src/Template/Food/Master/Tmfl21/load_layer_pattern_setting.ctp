<?php
//インポート
use App\Controller\Food\Master\Dao\Tmfl21Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $patternData
 * @var array         $meisaiFormData
 * @var array         $getsudoList
 * @var array         $fixedTimeList
 * @var string        $resultMessage
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 23.10.30 V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 松本
 */
?>
<div id="patternSettingLayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">変形労働パターン設定</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
            <div id="actionResetPatternSettingLayer" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="patternSettingLayerMessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="patternSettingLayerMessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'patternForm', 'type' => 'post']); ?>
    <div id="patternSettingLayerMeisai">
        <table id="patternSettingLayerTable" class="criteria-table header-table">
            <tr>
                <?php if ($meisaiFormData['execMode'] === Tmfl21Dao::EXEC_MODE_INSERT): ?>
                    <?php if (!$patternData['existsKigyoBasePattern']): ?>
                        <td id="patternCodeLabel" class="criteria-cell-label header-table-head table-cell-center" colspan="2">
                            企業基本設定
                        </td>
                        <?= $this->AspitFood->hidden('patternCode', ['val' => '0']); ?>
                    <?php else: ?>
                        <td id="patternCodeLabel" class="criteria-cell-label header-table-head">
                            パターンコード
                        </td>
                        <td class="cell-field">
                            <?= $this->AspitFood->text('patternCode', 4, ['val' => '', 'class' => 'numeric-4']); ?>
                        </td>
                    <?php endif; ?>
                <?php elseif ($meisaiFormData['selectedPatternCode'] === '0'): ?>
                    <td class="criteria-cell-label header-table-head table-cell-center" colspan="2">
                        企業基本設定
                        <?= $this->AspitFood->hidden('patternCode', ['val' => h($meisaiFormData['selectedPatternCode'])]); ?>
                    </td>
                <?php else: ?>
                    <td class="criteria-cell-label header-table-head">
                        パターンコード
                    </td>
                    <td class="cell-field">
                        <?= h($meisaiFormData['selectedPatternCode']) ?>
                        <?= $this->AspitFood->hidden('patternCode', ['val' => h($meisaiFormData['selectedPatternCode'])]); ?>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <td class="criteria-cell-label header-table-head">
                    パターン名
                </td>
                <td class="cell-field layer-pattern-name">
                    <?= $this->AspitFood->text('patternName', 50, ['val' => $meisaiFormData['selectedPatternName'], 'class' => 'width-full']); ?>
                    (全角25文字まで)
                </td>
            </tr>
        </table>
        <table id="patternSettingLayerTable2" class="criteria-table">
            <tr>
                <td colspan="5" class="criteria-cell-label table-cell-center">
                    一般
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label header-table-head">
                    日／労働時間
                </td>
                <td class="criteria-cell-label">
                    社員
                </td>
                <td class="cell-field">
                    <?= $this->AspitFood->text('dayWorkTime_Shain', 2, ['value' => h($patternData['日労働時間']), 'class' => 'numeric-4']); ?>
                </td>
                <td class="criteria-cell-label">
                    ＰＡ
                </td>
                <td class="cell-field">
                    <?= $this->AspitFood->text('dayWorkTime_PA', 2, ['value' => h($patternData['日労働時間PA']), 'class' => 'numeric-4']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    週／労働時間
                </td>
                <td class="criteria-cell-label">
                    社員
                </td>
                <td class="cell-field">
                    <?= $this->AspitFood->text('weekWorkTime_Shain', 3, ['value' => h($patternData['週労働時間']), 'class' => 'numeric-4']); ?>
                </td>
                <td class="criteria-cell-label">
                    ＰＡ
                </td>
                <td class="cell-field">
                    <?= $this->AspitFood->text('weekWorkTime_PA', 3, ['value' => h($patternData['週労働時間PA']), 'class' => 'numeric-4']); ?>
                </td>
            </tr>
            <tr>
                <td colspan="5" class="criteria-cell-label table-cell-center">
                    留学生
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label header-table-head">
                    日／労働時間
                </td>
                <td colspan="4" class="cell-field">
                    <?= $this->AspitFood->text('dayWorkTime_Foreign', 2, ['value' => h($patternData['日労働時間留学生']), 'class' => 'numeric-4']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    週／労働時間
                </td>
                <td colspan="4" class="cell-field">
                    <?= $this->AspitFood->text('weekWorkTime_Foreign', 3, ['value' => h($patternData['週労働時間留学生']), 'class' => 'numeric-4']); ?>
                </td>
            </tr>
            <?php if ($patternData['変形労働種別'] === Tmfl21Dao::CHANGE_WORK_TYPE_MONTH): ?>
                <tr>
                    <td rowspan="2" class="criteria-cell-label">
                        所定時間計算設定<br>
                        ＊月所定時間＝週／労働時間×月の日数÷７
                    </td>
                    <td class="criteria-cell-label">
                        桁数
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('monthDigit', ['0' => '整数', '1' => '小数点以下1桁', '2' => '小数点以下2桁'], ['val' => $patternData['桁数']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        端数処理
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('monthHasuShori', ['2' => '切り上げ', '1' => '四捨五入', '0' => '切り捨て'], ['val' => $patternData['端数処理']]); ?>
                    </td>
                </tr>
            <?php else: ?>
                <?= $this->AspitFood->hidden('monthDigit', ['val' => $patternData['桁数']]) ?>
                <?= $this->AspitFood->hidden('monthHasuShori', ['val' => $patternData['端数処理']]) ?>
            <?php endif; ?>
        </table>
        <?php if ($patternData['変形労働種別'] === Tmfl21Dao::CHANGE_WORK_TYPE_MONTH): ?>
            <div id="fixedTimeCalculate" class="reset-criteria-button text-button">
                所定時間計算実行
            </div>
            <div class="fixed-time-area">
                <div class="criteria-tab-area flexbox-space-between nendo-tabs">
                    <div id="loadTabNendo_1" class="reset-criteria-button text-button">
                        <?= h(substr($getsudoList[0][0]['年月'], 0, 4)) ?>年度
                        <?= $this->AspitFood->hidden('nendo_1', ['val' => h(substr($getsudoList[0][0]['年月'], 0, 4))]) ?>
                    </div>
                    <div id="loadTabNendo_2" class="reset-criteria-button text-button">
                        <?= h(substr($getsudoList[1][0]['年月'], 0, 4)) ?>年度
                        <?= $this->AspitFood->hidden('nendo_2', ['val' => h(substr($getsudoList[1][0]['年月'], 0, 4))]) ?>
                    </div>
                    <div id="loadTabNendo_3" class="reset-criteria-button text-button">
                        <?= h(substr($getsudoList[2][0]['年月'], 0, 4)) ?>年度
                        <?= $this->AspitFood->hidden('nendo_3', ['val' => h(substr($getsudoList[2][0]['年月'], 0, 4))]) ?>
                    </div>
                </div>
                <?php for ($idx1 = 0; $idx1 <= 2; $idx1++): ?>
                    <div class="<?= h($idx1 === 1 ? '' : 'display-none') ?>"
                         id="criteriaTabContent_<?= h($idx1 + 1) ?>">
                        <table id="detailTable_fixedTimeSetting_<?= h($idx1 + 1) ?>" class="detail-table">
                            <thead>
                            <tr>
                                <td rowspan="2" class="cell-getsudo">
                                    月度
                                </td>
                                <td rowspan="2">
                                    日数
                                </td>
                                <td>
                                    社員
                                </td>
                                <td>
                                    ＰＡ
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    所定時間
                                </td>
                                <td>
                                    所定時間
                                </td>
                            </tr>
                            </thead>
                            <tbody>
                            <?php for ($idx2 = 0; $idx2 <= 11; $idx2++): ?>
                                <tr>
                                    <td>
                                        <?= h((integer)substr($getsudoList[$idx1][$idx2]['年月'], -2)) ?>
                                        月度：
                                        <?= h($getsudoList[$idx1][$idx2]['範囲']) ?>
                                    </td>
                                    <td class="cell-dayCount">
                                        <?= h($getsudoList[$idx1][$idx2]['日数']) ?>
                                        <?= $this->AspitFood->hidden('dayCount_' . h(substr($getsudoList[$idx1][$idx2]['年月'], 0, 4) . substr($getsudoList[$idx1][$idx2]['年月'], -2)), ['val' => $getsudoList[$idx1][$idx2]['日数']]); ?>
                                    </td>
                                    <td class="cell-monthFixedTime">
                                        <?= $this->AspitFood->text('monthFixedTimeShain_' . h(substr($getsudoList[$idx1][$idx2]['年月'], 0, 4) . substr($getsudoList[$idx1][$idx2]['年月'], -2)), 6, ['class' => ' numeric-7', 'value' => isset($fixedTimeList[$getsudoList[$idx1][$idx2]['年月']]['月所定時間社員']) ? $fixedTimeList[$getsudoList[$idx1][$idx2]['年月']]['月所定時間社員'] + 0 !== 0 ? $fixedTimeList[$getsudoList[$idx1][$idx2]['年月']]['月所定時間社員'] + 0 : '' : '']); ?>
                                    </td>
                                    <td class="cell-monthFixedTime">
                                        <?= $this->AspitFood->text('monthFixedTimePA_' . h(substr($getsudoList[$idx1][$idx2]['年月'], 0, 4) . substr($getsudoList[$idx1][$idx2]['年月'], -2)), 6, ['class' => ' numeric-7', 'value' => isset($fixedTimeList[$getsudoList[$idx1][$idx2]['年月']]['月所定時間PA']) ? $fixedTimeList[$getsudoList[$idx1][$idx2]['年月']]['月所定時間PA'] + 0 !== 0 ? $fixedTimeList[$getsudoList[$idx1][$idx2]['年月']]['月所定時間PA'] + 0 : '' : '']); ?>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
        <div class="flexbox-flex-end bottom-action-button">
            <?php if ($meisaiFormData['execMode'] !== Tmfl21Dao::EXEC_MODE_INSERT && $meisaiFormData['selectedPatternCode'] !== '0'): ?>
                <div id="actionDelete" class="command-button command-important text-button">
                    削除
                </div>
            <?php endif; ?>
            <div id="actionSave" class="command-button command-important text-button">
                更新
            </div>
        </div>
        <?= $this->AspitFood->hidden('monthWorkTime_Shain', ['val' => '0']); ?><?php //TODO:[M_変形労働ﾊﾟﾀｰﾝ].[月換算用労働時間]現在使用していないので、再度使うか項目削除まで退避 ?>
        <?= $this->AspitFood->hidden('monthWorkTime_PA', ['val' => '0']); ?><?php //TODO:[M_変形労働ﾊﾟﾀｰﾝ].[月換算用労働時間PA]現在使用していないので、再度使うか項目削除まで退避 ?>
        <?= $this->AspitFood->hidden('execMode', ['id' => 'patternSettingLayerExecMode', 'val' => h($meisaiFormData['execMode'])]); ?>
        <?= $this->AspitFood->hidden('changeWorkType', ['val' => h($patternData['変形労働種別'])]); ?>
        <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->hidden('resultMessage_patternSettingLayer', ['val' => $resultMessage]); ?>
</div>

