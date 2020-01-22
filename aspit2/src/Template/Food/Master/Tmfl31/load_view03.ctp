<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $patternData
 * @var mixed[]       $meisaiFormData
 */
?>
<?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
    <?php // JS・CSS追加読み込み ?>
    <?php echo $this->Html->css("Food/Master/Tmfl31.css"); ?>
    <?php echo $this->Html->script("Food/Master/Tmfl31.js"); ?>
    <?php // JS初期処理実施 ?>
    <script>
        afOnloadOnce();
    </script>
<?php } ?>

<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">警告詳細設定</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
            <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "0") : ?>
                <div id="actionResetInputView03" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'patternForm', 'type' => 'post']); ?>
    <div id="view03Meisai" class="">

        <?php if ($meisaiFormData["execMode"] === "1" && $patternData["existsKigyoBasePattern"] === "0") { ?>
            <table class="criteria-table">
                <tbody>
                <tr>
                    <td class="cell-field table-cell-center">
                        <?= $this->AspitFood->radio('registerType', ["0" => "企業基本設定", "1" => "パターン設定"], ['val' => "0"]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
        <?php } // end if ?>


        <table id="criteriaTableView03" class="criteria-table header-table">
            <tbody>
            <tr>
                <?php if ($meisaiFormData["execMode"] === "1") { ?>
                    <td id="patternCodeLabel" class="criteria-cell-label header-table-head">パターンコード</td>
                    <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                        <td class="cell-field"><?= h($meisaiFormData["selectedPatternCode"]) ?></td>
                    <?php } else { ?>
                        <td class="cell-field">
                            <input type="text" id="patternCode" name="patternCode" maxlength="4">
                        </td>
                    <?php } // end if ?>
                <?php } else if ($meisaiFormData["selectedPatternCode"] === "0") { ?>
                    <td class="criteria-cell-label header-table-head table-cell-center" colspan="2">
                        企業基本設定
                        <input type="hidden" id="patternCode" name="patternCode"
                               value="<?= h($meisaiFormData["selectedPatternCode"]) ?>">
                    </td>
                <?php } else { ?>
                    <td class="criteria-cell-label header-table-head">パターンコード</td>
                    <td class="cell-field">
                        <?= h($meisaiFormData["selectedPatternCode"]) ?>
                        <input type="hidden" id="patternCode" name="patternCode"
                               value="<?= h($meisaiFormData["selectedPatternCode"]) ?>">
                    </td>
                <?php } // end if ?>
            </tr>
            <tr>
                <td class="criteria-cell-label header-table-head">
                    パターン名</td>
                <td class="cell-field">
                    <?php if ($meisaiFormData["moveFromPatternSelectFlg"] === "1") { ?>
                        <?= h($meisaiFormData["selectedPatternName"]) ?>
                        <input type="hidden" id="patternName" name="patternName"
                               value="<?= h($meisaiFormData["selectedPatternName"]) ?>">
                    <?php } else { ?>
                        <input type="text" id="patternName" name="patternName"
                               value="<?= h($meisaiFormData["selectedPatternName"]) ?>"
                               maxlength="50"> (全角25文字まで)
                    <?php } // end if ?>
                </td>
            </tr>
            </tbody>
        </table>
        <br>
        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] !== "1") { ?>
            <table id="criteriaTableDetailView03" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="5">警告_シフト_一般</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">警告_勤怠_一般</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">労基限度_勤怠_一般</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">日／労働時間</td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_0_0" id="inputValue_0_0" class="" maxlength="2"
                               value="<?= h($patternData["シフト_社員労働時間_日"]) ?>">
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_0_1" id="inputValue_0_1" class="" maxlength="2"
                               value="<?= h($patternData["シフト_PA労働時間_日"]) ?>">
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field" nowrap="">
                        <input type="text" name="inputValue_0_2" id="inputValue_0_2" class="" maxlength="2"
                               value="<?= h($patternData["勤怠_社員労働時間_日"]) ?>">
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_0_3" id="inputValue_0_3" class="" maxlength="2"
                               value="<?= h($patternData["勤怠_PA労働時間_日"]) ?>">
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_社員労働時間_日"]) ?>
                            <input type="hidden" name="inputValue_0_4" id="inputValue_0_4" class="" maxlength="2"
                                   value="<?= h($patternData["労基限度_社員労働時間_日"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_0_4" id="inputValue_0_4" class="" maxlength="2"
                                   value="<?= h($patternData["労基限度_社員労働時間_日"]) ?>">
                        <?php endif; ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_PA労働時間_日"]) ?>
                            <input type="hidden" name="inputValue_0_5" id="inputValue_0_5" class="" maxlength="2"
                                   value="<?= h($patternData["労基限度_PA労働時間_日"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_0_5" id="inputValue_0_5" class="" maxlength="2"
                                   value="<?= h($patternData["労基限度_PA労働時間_日"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">週／労働時間</td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_1_0" id="inputValue_1_0" class="" maxlength="3"
                               value="<?= h($patternData["シフト_社員労働時間_週"]) ?>">
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_1_1" id="inputValue_1_1" class="" maxlength="3"
                               value="<?= h($patternData["シフト_PA労働時間_週"]) ?>">
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field" nowrap="">
                        <input type="text" name="inputValue_1_2" id="inputValue_1_2" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_社員労働時間_週"]) ?>">
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_1_3" id="inputValue_1_3" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_PA労働時間_週"]) ?>">
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_社員労働時間_週"]) ?>
                            <input type="hidden" name="inputValue_1_4" id="inputValue_1_4" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_社員労働時間_週"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_1_4" id="inputValue_1_4" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_社員労働時間_週"]) ?>">
                        <?php endif; ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_PA労働時間_週"]) ?>
                            <input type="hidden" name="inputValue_1_5" id="inputValue_1_5" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_PA労働時間_週"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_1_5" id="inputValue_1_5" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_PA労働時間_週"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">週／労働時間／月・年換算用</td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_2_0" id="inputValue_2_0" class="" maxlength="3"
                               value="<?= h($patternData["シフト_社員労働時間_週_月年換算"]) ?>">
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_2_1" id="inputValue_2_1" class="" maxlength="3"
                               value="<?= h($patternData["シフト_PA労働時間_週_月年換算"]) ?>">
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field" nowrap="">
                        <input type="text" name="inputValue_2_2" id="inputValue_2_2" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_社員労働時間_週_月年換算"]) ?>">
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <input type="text" name="inputValue_2_3" id="inputValue_2_3" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_PA労働時間_週_月年換算"]) ?>">
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_社員労働時間_週_月年換算"]) ?>
                            <input type="hidden" name="inputValue_2_4" id="inputValue_2_4" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_社員労働時間_週_月年換算"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_2_4" id="inputValue_2_4" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_社員労働時間_週_月年換算"]) ?>">
                        <?php endif; ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_PA労働時間_週_月年換算"]) ?>
                            <input type="hidden" name="inputValue_2_5" id="inputValue_2_5" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_PA労働時間_週_月年換算"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_2_5" id="inputValue_2_5" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_PA労働時間_週_月年換算"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">年間労働日数</td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_3_0" id="inputValue_3_0" class="" maxlength="3"
                               value="<?= h($patternData["シフト_年間労働日数_警告"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_3_1" id="inputValue_3_1" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_年間労働日数_警告"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_年間労働日数_警告"]) ?>
                            <input type="hidden" name="inputValue_3_2" id="inputValue_3_2" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_年間労働日数_警告"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_3_2" id="inputValue_3_2" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_年間労働日数_警告"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">連続勤務日数</td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_4_0" id="inputValue_4_0" class="" maxlength="3"
                               value="<?= h($patternData["シフト_連続勤務日数_警告"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_4_1" id="inputValue_4_1" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_連続勤務日数_警告"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_連続勤務日数_警告"]) ?>
                            <input type="hidden" name="inputValue_4_2" id="inputValue_4_2" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_連続勤務日数_警告"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_4_2" id="inputValue_4_2" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_連続勤務日数_警告"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="5">警告_シフト_留学生</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">警告_勤怠_留学生</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">労基限度_勤怠_留学生</td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">日／労働時間</td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_5_0" id="inputValue_5_0" class="" maxlength="2"
                               value="<?= h($patternData["シフト_留学生労働時間_日"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_5_1" id="inputValue_5_1" class="" maxlength="2"
                               value="<?= h($patternData["勤怠_留学生労働時間_日"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_留学生労働時間_日"]) ?>
                            <input type="hidden" name="inputValue_5_2" id="inputValue_5_2" class="" maxlength="2"
                                   value="<?= h($patternData["労基限度_留学生労働時間_日"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_5_2" id="inputValue_5_2" class="" maxlength="2"
                                   value="<?= h($patternData["労基限度_留学生労働時間_日"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">週／労働時間</td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_6_0" id="inputValue_6_0" class="" maxlength="3"
                               value="<?= h($patternData["シフト_留学生労働時間_週"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <input type="text" name="inputValue_6_1" id="inputValue_6_1" class="" maxlength="3"
                               value="<?= h($patternData["勤怠_留学生労働時間_週"]) ?>">
                    </td>
                    <td class="cell-field" colspan="4">
                        <?php if ($patternData["労基限度設定区分"] === '1'): ?>
                            <?= h($patternData["労基限度_留学生労働時間_週"]) ?>
                            <input type="hidden" name="inputValue_6_2" id="inputValue_6_2" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_留学生労働時間_週"]) ?>">
                        <?php else: ?>
                            <input type="text" name="inputValue_6_2" id="inputValue_6_2" class="" maxlength="3"
                                   value="<?= h($patternData["労基限度_留学生労働時間_週"]) ?>">
                        <?php endif; ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <br>
            <?php if ($patternData["変形労働"] === "3") { ?>
                <table class="criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label header-table-head">月／労働時間</td>
                        <td class="cell-field">
                            <div id="actionOpenLayer04" class="reset-criteria-button text-button">
                                労働時間設定
                            </div>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <br>
            <?php } ?>

            <table id="criteriaTableOverTimeView03" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="2">警告_シフト_残業時間
                    </td>
                    <td class="criteria-cell-label table-cell-center　" colspan="2">警告_勤怠_残業時間
                        <span class="description"><?= $this->AspitFood->questionIcon(['type'=>'white']) ?>
                            <input type="hidden" class="id" value="description_SearchName">
                        </span>
                    </td>

                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">１週間ごとの累計残業時間</td>
                    <td class="cell-field bottom-table-value-first">
                        <input type="text" name="inputValueOverTime_0_0" id="inputValueOverTime_0_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_1週間"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">１週間ごとの累計残業時間</td>
                    <td class="cell-field bottom-table-value-first">
                        <input type="text" name="inputValueOverTime_0_1" id="inputValueOverTime_0_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_1週間"]) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">２週間ごとの累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_1_0" id="inputValueOverTime_1_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_2週間"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">２週間ごとの累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_1_1" id="inputValueOverTime_1_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_2週間"]) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">４週間ごとの累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_2_0" id="inputValueOverTime_2_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_4週間"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">４週間ごとの累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_2_1" id="inputValueOverTime_2_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_4週間"]) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">１ヶ月の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_3_0" id="inputValueOverTime_3_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_1ヶ月"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">１ヶ月の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_3_1" id="inputValueOverTime_3_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_1ヶ月"]) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">２ヶ月の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_4_0" id="inputValueOverTime_4_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_2ヶ月"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">２ヶ月の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_4_1" id="inputValueOverTime_4_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_2ヶ月"]) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">３ヶ月の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_5_0" id="inputValueOverTime_5_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_3ヶ月"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">３ヶ月の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_5_1" id="inputValueOverTime_5_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_3ヶ月"]) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">１年間の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_6_0" id="inputValueOverTime_6_0" class=""
                               maxlength="3" value="<?= h($patternData["シフト_残業時間_1年間"]) ?>">
                    </td>
                    <td class="criteria-cell-label header-table-head">１年間の累計残業時間</td>
                    <td class="cell-field">
                        <input type="text" name="inputValueOverTime_6_1" id="inputValueOverTime_6_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_残業時間_1年間"]) ?>">
                    </td>
                </tr>
                </tbody>
            </table>
            <br>
            <table id="criteriaOverTimeSetView03" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="4">１ヶ月の残業時間警告
                        <span class="description"><?= $this->AspitFood->questionIcon(['type'=>'white']) ?>
                            <input type="hidden" class="id" value="description_minAmount">
                    </td>
                </tr>
                <tr>
                    <?php //TODO:数字が表示されない　?>
                    <td class="criteria-cell-label header-table-head">設定１</td>
                    <td class="cell-field bottom-table-value-first" colspan="3">１日目～
                        <select name="selectValueOverTimeSet_0" id="selectValueOverTimeSet_0" class="value-over-time">
                            <option value="0" <?php if ($patternData["勤怠_１か月残業時間_設定1日数"] === "0") {
                                echo "selected";
                            } ?>>
                            </option>
                            <?php for ($i = 2; $i <= 27; $i++) { ?>
                                    <option value=<?= h(substr("0" . $i, -2, 2)) ?><?php if ($patternData["勤怠_１か月残業時間_設定1日数"] === "$i") {
                                            echo "selected";
                                        } ?>><?= h($i) ?></option>
                            <?php } // end for ?>
                            <option value="99" <?php if ($patternData["勤怠_１か月残業時間_設定1日数"] === "99") {
                                echo "selected";
                            } ?>>月度末</option>
                        </select><span class="mar-5mar-10">日目まで</span>
                        <input type="text" name="inputValueOverTimeSet_0" id="inputValueOverTimeSet_0" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_１か月残業時間_設定1"]) ?>"> 時間
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">設定２</td>
                    <td class="cell-field bottom-table-value-first" colspan="3">１日目～
                        <select name="selectValueOverTimeSet_1" id="selectValueOverTimeSet_1" class="value-over-time">
                            <option value="0" <?php if ($patternData["勤怠_１か月残業時間_設定2日数"] === "0") {
                                echo "selected";
                            } ?>>
                            </option>
                            <?php for ($i = 2; $i <= 27; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?php if ($patternData["勤怠_１か月残業時間_設定2日数"] === "") {
                                        echo "selected";
                                    } ?><?= h($i) ?></option>
                            <?php } // end for ?>
                            <option value="99" <?php if ($patternData["勤怠_１か月残業時間_設定2日数"] === "99") {
                                echo "selected";
                            } ?>>月度末
                            </option>
                        </select><span class="mar-5mar-10">日目まで</span>
                        <input type="text" name="inputValueOverTimeSet_1" id="inputValueOverTimeSet_1" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_１か月残業時間_設定2"]) ?>"> 時間
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">設定３</td>
                    <td class="cell-field bottom-table-value-first" colspan="3">１日目～
                        <select name="selectValueOverTimeSet_2" id="selectValueOverTimeSet_2" class="value-over-time">
                            <option value="0" <?php if ($patternData["勤怠_１か月残業時間_設定3日数"] === "0") {
                                echo "selected";
                            } ?>>
                            </option>
                            <?php for ($i = 2; $i <= 27; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?php if ($patternData["勤怠_１か月残業時間_設定3日数"] === "") {
                                        echo "selected";
                                    } ?><?= h($i) ?></option>
                            <?php } // end for ?>
                            <option value="99" <?php if ($patternData["勤怠_１か月残業時間_設定3日数"] === "99") {
                                echo "selected";
                            } ?>>月度末
                            </option>
                        </select><span class="mar-5mar-10">日目まで</span>
                        <input type="text" name="inputValueOverTimeSet_2" id="inputValueOverTimeSet_2" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_１か月残業時間_設定3"]) ?>"> 時間
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">設定４</td>
                    <td class="cell-field bottom-table-value-first" colspan="3">１日目～
                        <select name="selectValueOverTimeSet_3" id="selectValueOverTimeSet_3" class="value-over-time">
                            <option value="0" <?php if ($patternData["勤怠_１か月残業時間_設定4日数"] === "0") {
                                echo "selected";
                            } ?>>
                            </option>
                            <?php for ($i = 2; $i <= 27; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?php if ($patternData["勤怠_１か月残業時間_設定4日数"] === "") {
                                        echo "selected";
                                    } ?><?= h($i) ?></option>
                            <?php } // end for ?>
                            <option value="99" <?php if ($patternData["勤怠_１か月残業時間_設定4日数"] === "99") {
                                echo "selected";
                            } ?>>月度末
                            </option>
                        </select><span class="mar-5mar-10">日目まで</span>
                        <input type="text" name="inputValueOverTimeSet_3" id="inputValueOverTimeSet_3" class=""
                               maxlength="3" value="<?= h($patternData["勤怠_１か月残業時間_設定4"]) ?>"> 時間

                    </td>
                </tr>

                </tbody>
            </table>

        <?php } else { ?>

            <table class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="5">警告_シフト_一般</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">警告_勤怠_一般</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">労基限度_勤怠_一般</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">日／労働時間</td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_社員労働時間_日"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_PA労働時間_日"]) ?>
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field" nowrap="">
                        <?= h($patternData["勤怠_社員労働時間_日"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_PA労働時間_日"]) ?>
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?= h($patternData["労基限度_社員労働時間_日"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["労基限度_PA労働時間_日"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">週／労働時間</td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_社員労働時間_週"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_PA労働時間_週"]) ?>
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field" nowrap="">
                        <?= h($patternData["勤怠_社員労働時間_週"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_PA労働時間_週"]) ?>
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?= h($patternData["労基限度_社員労働時間_週"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["労基限度_PA労働時間_週"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">週／労働時間／月・年2換算用</td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_社員労働時間_週_月年換算"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_PA労働時間_週_月年換算"]) ?>
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field" nowrap="">
                        <?= h($patternData["勤怠_社員労働時間_週_月年換算"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_PA労働時間_週_月年換算"]) ?>
                    </td>
                    <td class="criteria-cell-label">社員</td>
                    <td class="cell-field">
                        <?= h($patternData["労基限度_社員労働時間_週_月年換算"]) ?>
                    </td>
                    <td class="criteria-cell-label">ＰＡ</td>
                    <td class="cell-field">
                        <?= h($patternData["労基限度_PA労働時間_週_月年換算"]) ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">年間労働日数</td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["シフト_年間労働日数_警告"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["勤怠_年間労働日数_警告"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["労基限度_年間労働日数_警告"]) ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">連続勤務日数</td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["シフト_連続勤務日数_警告"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["勤怠_連続勤務日数_警告"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["労基限度_連続勤務日数_警告"]) ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="5">警告_シフト_留学生</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">警告_勤怠_留学生</td>
                    <td class="criteria-cell-label table-cell-center" colspan="4">労基限度_勤怠_留学生</td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">日／労働時間</td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["シフト_留学生労働時間_日"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["勤怠_留学生労働時間_日"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["労基限度_留学生労働時間_日"]) ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label header-table-head">週／労働時間</td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["シフト_留学生労働時間_週"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["勤怠_留学生労働時間_週"]) ?>
                    </td>
                    <td class="cell-field" colspan="4">
                        <?= h($patternData["労基限度_留学生労働時間_週"]) ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <br>

            <?php if ($patternData["変形労働"] === "3") { ?>
                <table class="criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label header-table-head">月／労働時間</td>
                        <td class="cell-field">
                            <div id="actionOpenLayer04" class="reset-criteria-button text-button">
                                労働時間設定
                            </div>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <br>
            <?php } ?>
            <table class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="2">警告_シフト_残業時間
                    </td>
                    <td class="criteria-cell-label table-cell-center" colspan="2">警告_勤怠_残業時間</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／１週間</td>
                    <td class="cell-field bottom-table-value-first">
                        <?= h($patternData["シフト_残業時間_1週間"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／１週間</td>
                    <td class="cell-field bottom-table-value-first">
                        <?= h($patternData["勤怠_残業時間_1週間"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／２週間</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_残業時間_2週間"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／２週間</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_残業時間_2週間"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／４週間</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_残業時間_4週間"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／４週間</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_残業時間_4週間"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／１ヶ月</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_残業時間_1ヶ月"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／１ヶ月</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_残業時間_1ヶ月"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／２ヶ月</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_残業時間_2ヶ月"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／２ヶ月</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_残業時間_2ヶ月"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／３ヶ月</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_残業時間_3ヶ月"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／３ヶ月</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_残業時間_3ヶ月"]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label header-table-head">残業時間／１年間</td>
                    <td class="cell-field">
                        <?= h($patternData["シフト_残業時間_1年間"]) ?>
                    </td>
                    <td class="criteria-cell-label header-table-head">残業時間／１年間</td>
                    <td class="cell-field">
                        <?= h($patternData["勤怠_残業時間_1年間"]) ?>
                    </td>
                </tr>
                </tbody>
            </table>
        <?php } // end if ?>

        <?php if ($meisaiFormData["moveFromPatternSelectFlg"] !== "1") { ?>
            <div class="flexbox-flex-end bottom-action-button">
                <?php if ($meisaiFormData["execMode"] !== "1") { ?>
                    <div id="actionDelete" class="command-button command-important text-button">
                        削除
                    </div>
                <?php } // end if ?>
                <div id="actionSave" class="command-button command-important text-button">
                    更新
                </div>
            </div>
        <?php } // end if ?>

        <input type="hidden" id="view03execMode" name="execMode" value="<?= h($meisaiFormData["execMode"]) ?>">
        <input type="hidden" id="workLimitSettingKubun" name="workLimitSettingKubun"
               value="<?= h($patternData["労基限度設定区分"]) ?>">
        <input type="hidden" id="changeWorkType" name="changeWorkType" value="<?= h($patternData["変形労働"]) ?>">
        <input type="hidden" id="yearStartDate" name="yearStartDate" value="<?= h($patternData["年初日"]) ?>">
        <input type="hidden" id="createDateTime" name="createDateTime"
               value="<?= h($meisaiFormData["createDateTime"]) ?>">
        <input type="hidden" id="moveFromPatternSelectFlg" name="moveFromPatternSelectFlg"
               value="<?= h($meisaiFormData["moveFromPatternSelectFlg"]) ?>">
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>
