<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $normalTempSaveDataList
 * @var mixed[]       $internationalTempSaveDataList
 * @var int           $resultCode
 * @var string        $resultMessage
 */
?>

<?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'workTimeSettingForm', 'type' => 'post']); ?>
<div id="view04Meisai" class="">
    <table id="view04MeisaiHeaderTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <?php if ($meisaiFormData["workTimeSettingType"] === "0") { ?>
                    基本設定
                <?php } else { ?>
                    <?= h($meisaiFormData["selectSettingYear"]) ?>年度
                <?php } // end if ?>
            </td>
            <?php if ($meisaiFormData["isVisibleWorkTimeRegisterType"] === "1") { ?>
                <td class="criteria-cell-label">
                    <?php if ($meisaiFormData["workTimeRegisterType"] === "0") { ?>
                        通常登録
                    <?php } else { ?>
                        複写登録
                    <?php } // end if ?>
                </td>
            <?php } // end if ?>
            <td class="criteria-cell-header-right"
                <?php if ($meisaiFormData["isVisibleWorkTimeRegisterType"] !== "1") { ?>
                    colspan="2"
                <?php } // end if ?>
            >
                <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "0") { ?>
                    <div id="actionInputResetView04" class="reset-criteria-button text-button">
                        入力リセット
                    </div>
                <?php } else { ?>
                    &nbsp;
                <?php } // end if ?>
            </td>
        <tr>
    </table>

    <table id="view04NormalTable" class="criteria-table">
        <?php if ($meisaiFormData["settingTypeNormal"] === "1") { ?>
            <?php //************ 警告詳細設定（一般） ************ ?>
            <tr>
                <td class="criteria-cell-label" colspan="6">警告_シフト_一般</td>
                <td class="criteria-cell-label" colspan="4">警告_勤怠_一般</td>
                <td class="criteria-cell-label" colspan="4">労基限度_勤怠_一般</td>
            </tr>
            <?php
            for ($i = 0; $i < 12; $i++) {
                $month = substr($meisaiFormData["yearStartDate"], 0, 2) + $i;
                if ($month > 12) $month -= 12;
                ?>
                <tr>
                    <?php if ($i === 0) { ?>
                        <td class="criteria-cell-label" rowspan="13">月／労働時間</td>
                    <?php } // end if ?>
                    <td class="criteria-cell-label"><?= h($month) ?> 月</td>

                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <?= h($normalTempSaveDataList[$month]["シフト_社員労働時間"]) ?>
                                <input type="hidden" name="inputNormalValue_<?= h($i) ?>_0"
                                       id="inputNormalValue_<?= h($i) ?>_0"
                                       value="<?= h($normalTempSaveDataList[$month]['シフト_社員労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_0"
                                       id="inputNormalValue_<?= h($i) ?>_0"
                                       value="<?= h($normalTempSaveDataList[$month]['シフト_社員労働時間']) ?>" maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_0"
                                       id="inputNormalValue_<?= h($i) ?>_0"
                                       value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <?= h($normalTempSaveDataList[$month]["シフト_PA労働時間"]) ?>
                                <input type="hidden" name="inputNormalValue_<?= h($i) ?>_1"
                                       id="inputNormalValue_<?= h($i) ?>_1"
                                       value="<?= h($normalTempSaveDataList[$month]['シフト_PA労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_1"
                                       id="inputNormalValue_<?= h($i) ?>_1"
                                       value="<?= h($normalTempSaveDataList[$month]['シフト_PA労働時間']) ?>" maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_1"
                                       id="inputNormalValue_<?= h($i) ?>_1" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <?= h($normalTempSaveDataList[$month]["勤怠_社員労働時間"]) ?>
                                <input type="hidden" name="inputNormalValue_<?= h($i) ?>_2"
                                       id="inputNormalValue_<?= h($i) ?>_2"
                                       value="<?= h($normalTempSaveDataList[$month]['勤怠_社員労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_2"
                                       id="inputNormalValue_<?= h($i) ?>_2"
                                       value="<?= h($normalTempSaveDataList[$month]['勤怠_社員労働時間']) ?>" maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_2"
                                       id="inputNormalValue_<?= h($i) ?>_2" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <?= h($normalTempSaveDataList[$month]["勤怠_PA労働時間"]) ?>
                                <input type="hidden" name="inputNormalValue_<?= h($i) ?>_3"
                                       id="inputNormalValue_<?= h($i) ?>_3"
                                       value="<?= h($normalTempSaveDataList[$month]['勤怠_PA労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_3"
                                       id="inputNormalValue_<?= h($i) ?>_3"
                                       value="<?= h($normalTempSaveDataList[$month]['勤怠_PA労働時間']) ?>" maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_3"
                                       id="inputNormalValue_<?= h($i) ?>_3" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <?= h($normalTempSaveDataList[$month]["労基限度_社員労働時間"]) ?>
                                <input type="hidden" name="inputNormalValue_<?= h($i) ?>_4"
                                       id="inputNormalValue_<?= h($i) ?>_4"
                                       value="<?= h($normalTempSaveDataList[$month]['労基限度_社員労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_4"
                                       id="inputNormalValue_<?= h($i) ?>_4"
                                       value="<?= h($normalTempSaveDataList[$month]['労基限度_社員労働時間']) ?>" maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_4"
                                       id="inputNormalValue_<?= h($i) ?>_4" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <?= h($normalTempSaveDataList[$month]["労基限度_PA労働時間"]) ?>
                                <input type="hidden" name="inputNormalValue_<?= h($i) ?>_5"
                                       id="inputNormalValue_<?= h($i) ?>_5"
                                       value="<?= h($normalTempSaveDataList[$month]['労基限度_PA労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($normalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_5"
                                       id="inputNormalValue_<?= h($i) ?>_5"
                                       value="<?= h($normalTempSaveDataList[$month]['労基限度_PA労働時間']) ?>" maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputNormalValue_<?= h($i) ?>_5"
                                       id="inputNormalValue_<?= h($i) ?>_5" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>
                </tr>
            <?php } // end for ?>

            <tr>
                <td class="criteria-cell-label">合計</td>
                <td class="criteria-cell-label">社員</td>
                <td class="cell-field"><span id="inputNormalValue_sum_0"></span></td>
                <td class="criteria-cell-label">ＰＡ</td>
                <td class="cell-field"><span id="inputNormalValue_sum_1"></span></td>
                <td class="criteria-cell-label">社員</td>
                <td class="cell-field"><span id="inputNormalValue_sum_2"></span></td>
                <td class="criteria-cell-label">ＰＡ</td>
                <td class="cell-field"><span id="inputNormalValue_sum_3"></span></td>
                <td class="criteria-cell-label">社員</td>
                <td class="cell-field"><span id="inputNormalValue_sum_4"></span></td>
                <td class="criteria-cell-label">ＰＡ</td>
                <td class="cell-field"><span id="inputNormalValue_sum_5"></span></td>
            </tr>
        <?php } // end if ?>
    </table>

    <table id="view04InternationalTable" class="criteria-table">
        <?php if ($meisaiFormData["settingTypeInternational"] === "1") { ?>
            <?php //************ 警告詳細設定（留学生） ************ ?>
            <tr>
                <td class="criteria-cell-label" colspan="3">警告_シフト_留学生</td>
                <td class="criteria-cell-label">警告_勤怠_留学生</td>
                <td class="criteria-cell-label">労基限度_勤怠_留学生</td>
            </tr>
            <?php
            for ($i = 0; $i < 12; $i++) {
                $month = substr($meisaiFormData["yearStartDate"], 0, 2) + $i;
                if ($month > 12) $month -= 12;
                ?>
                <tr>
                    <?php if ($i === 0) { ?>
                        <td class="criteria-cell-label" rowspan="13">月／労働時間</td>
                    <?php } // end if ?>
                    <td class="criteria-cell-label"><?= h($month) ?> 月</td>

                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($internationalTempSaveDataList) > 0) { ?>
                                <?= h($internationalTempSaveDataList[$month]["シフト_社員労働時間"]) ?>
                                <input type="hidden" name="inputInternationalValue_<?= h($i) ?>_0"
                                       id="inputInternationalValue_<?= h($i) ?>_0"
                                       value="<?= h($internationalTempSaveDataList[$month]['シフト_社員労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($internationalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputInternationalValue_<?= h($i) ?>_0"
                                       id="inputInternationalValue_<?= h($i) ?>_0"
                                       value="<?= h($internationalTempSaveDataList[$month]['シフト_社員労働時間']) ?>"
                                       maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputInternationalValue_<?= h($i) ?>_0"
                                       id="inputInternationalValue_<?= h($i) ?>_0" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($internationalTempSaveDataList) > 0) { ?>
                                <?= h($internationalTempSaveDataList[$month]["勤怠_社員労働時間"]) ?>
                                <input type="hidden" name="inputInternationalValue_<?= h($i) ?>_2"
                                       id="inputInternationalValue_<?= h($i) ?>_2"
                                       value="<?= h($internationalTempSaveDataList[$month]['勤怠_社員労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($internationalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputInternationalValue_<?= h($i) ?>_2"
                                       id="inputInternationalValue_<?= h($i) ?>_2"
                                       value="<?= h($internationalTempSaveDataList[$month]['勤怠_社員労働時間']) ?>"
                                       maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputInternationalValue_<?= h($i) ?>_2"
                                       id="inputInternationalValue_<?= h($i) ?>_2" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                    <td class="cell-field">
                        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                            <?php if (count($internationalTempSaveDataList) > 0) { ?>
                                <?= h($internationalTempSaveDataList[$month]["労基限度_社員労働時間"]) ?>
                                <input type="hidden" name="inputInternationalValue_<?= h($i) ?>_4"
                                       id="inputInternationalValue_<?= h($i) ?>_4"
                                       value="<?= h($internationalTempSaveDataList[$month]['労基限度_社員労働時間']) ?>">
                            <?php } else { ?>
                                0
                            <?php } // end if ?>
                        <?php } else { ?>
                            <?php if (count($internationalTempSaveDataList) > 0) { ?>
                                <input type="text" name="inputInternationalValue_<?= h($i) ?>_4"
                                       id="inputInternationalValue_<?= h($i) ?>_4"
                                       value="<?= h($internationalTempSaveDataList[$month]['労基限度_社員労働時間']) ?>"
                                       maxlength="3">
                            <?php } else { ?>
                                <input type="text" name="inputInternationalValue_<?= h($i) ?>_4"
                                       id="inputInternationalValue_<?= h($i) ?>_4" value="0" maxlength="3">
                            <?php } // end if ?>
                        <?php } // end if ?>
                    </td>

                </tr>
            <?php } // end for ?>

            <tr>
                <td class="criteria-cell-label">合計</td>
                <td class="cell-field"><span id="inputInternationalValue_sum_0"></span></td>
                <td class="cell-field"><span id="inputInternationalValue_sum_2"></span></td>
                <td class="cell-field"><span id="inputInternationalValue_sum_4"></span></td>
            </tr>
        <?php } // end if ?>
    </table>

    <table id="view04BottomCommandTable">
        <tr>
            <td class="cell_left">
                ※月・年間の労働時間の上限は、月／労働時間の設定内容が優先されます。
            </td>
            <td>
                <?php if ($meisaiFormData["moveFromPatternSelectFlg"] !== "1" && 
                          $meisaiFormData["workTimeRegisterType"] === "0" && 
                          !(count($normalTempSaveDataList) === 0 && count($internationalTempSaveDataList) === 0)) { ?>
                    <div id="actionTempSaveDelete" class="request-action-button text-button">
                        一時削除
                    </div>
                <?php } else { ?>
                    &nbsp;
                <?php } // end if ?>
            </td>
            <td>
                <?php if ($meisaiFormData["moveFromPatternSelectFlg"] !== "1") { ?>
                    <div id="actionTempSaveUpdate" class="request-action-button text-button">
                        一時保存
                    </div>
                <?php } else { ?>
                    &nbsp;
                <?php } // end if ?>
            </td>
        <tr>
    </table>
    <input type="hidden" id="hidSettingTypeNormal" name="settingTypeNormal"
           value="<?= h($meisaiFormData["settingTypeNormal"]) ?>">
    <input type="hidden" id="hidSettingTypeInternational" name="settingTypeInternational"
           value="<?= h($meisaiFormData["settingTypeInternational"]) ?>">
    <input type="hidden" id="hidCopyBaseYear" name="copyBaseYear" value="<?= h($meisaiFormData["copyBaseYear"]) ?>">
    <input type="hidden" id="hidSelectSettingYear" name="selectSettingYear"
           value="<?= h($meisaiFormData["selectSettingYear"]) ?>">
    <input type="hidden" id="hidTempSaveType" name="tempSaveType" value="1">

    <input type="hidden" id="hidPatternCode" name="patternCode" value="<?= h($meisaiFormData["patternCode"]) ?>">
    <input type="hidden" id="hitChangeWorkType" name="changeWorkType"
           value="<?= h($meisaiFormData["changeWorkType"]) ?>">
    <input type="hidden" id="hidYearStartDate" name="yearStartDate" value="<?= h($meisaiFormData["yearStartDate"]) ?>">
    <input type="hidden" id="hidCreateDateTime" name="createDateTime"
           value="<?= h($meisaiFormData["createDateTime"]) ?>">
    <input type="hidden" id="hidMoveFromPatternSelectFlg" name="moveFromPatternSelectFlg"
           value="<?= h($meisaiFormData["moveFromPatternSelectFlg"]) ?>">
</div>
<?= $this->AspitFood->formEnd(); ?>


