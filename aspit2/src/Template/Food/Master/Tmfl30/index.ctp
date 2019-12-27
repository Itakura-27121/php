<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $warningData
 * @var mixed[]       $mailDataList
 * @var mixed[]       $warningCategory
 * @var int           $titleRowSpan
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var string        $useWarningFlg
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($useWarningFlg === "1") { ?>
    <li id="commandWarning" class="text-button command-button">警告設定</li>
    <li id="commandWarningSetting" class="text-button command-button">警告<br>パターン<br>設定</li>
    <li id="commandWarningSelect" class="text-button command-button">警告<br>パターン<br>選択</li>
<?php } ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($useWarningFlg === "1" && !$resultMessage) { ?>
    <li id="commandUpdate" class="text-button command-button command-important">更新</li>
<?php } ?>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        <input type="hidden" id="useWarningFlg" value="<?= h($useWarningFlg) ?>">
    </div>
</div>

<?php if ($useWarningFlg === "1") : ?>
    <?php if (!$resultMessage) : ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'warningSettingForm', 'type' => 'post']); ?>
        <div id="resultContainer">
            <div id="actionResetInput" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
            <div style="clear: both;"></div>

            <table id="criteriaTable" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label" colspan="2">変形労働種別</td>
                    <td colspan="3">
                        <?php $changeWorkTypeArray = ["0" => "", "1" => "", "2" => "", "3" => ""]; ?>
                        <?php $changeWorkTypeArray[$warningData["変形労働"]] = "checked"; ?>
                        <input type="radio" class="change-work-type" name="changeWorkType" id='changeWorkType_0'
                               value='0' <?= h($changeWorkTypeArray["0"]) ?>>
                        <label for="changeWorkType_0">標準</label>
                        <input type="radio" class="change-work-type" name="changeWorkType" id='changeWorkType_1'
                               value='1' <?= h($changeWorkTypeArray["1"]) ?>>
                        <label for="changeWorkType_1">週変形</label>
                        <input type="radio" class="change-work-type" name="changeWorkType" id='changeWorkType_2'
                               value='2' <?= h($changeWorkTypeArray["2"]) ?>>
                        <label for="changeWorkType_2">月変形</label>
                        <input type="radio" class="change-work-type" name="changeWorkType" id='changeWorkType_3'
                               value='3' <?= h($changeWorkTypeArray["3"]) ?>>
                        <label for="changeWorkType_3">年変形</label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">年開始月</td>
                    <td colspan="3">
                        <select name="yearStartMonth" id="yearStartMonth">
                            <?php $checkMonth = (int)substr($warningData["年初日"], 0, 2); ?>
                            <?php for ($i = 1; $i <= 12; $i++) { ?>
                                <?php if ($i === $checkMonth) { ?>
                                    <option value=<?= h(substr("0" . $i, -2, 2)) ?> selected><?= h($i) ?></option>
                                <?php } else { ?>
                                    <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                                <?php } // end if ?>
                            <?php } // end for ?>
                        </select>
                        月
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">月開始日</td>
                    <td colspan="3">
                        <select name="monthStartDay" id="monthStartDay">
                            <?php for ($i = 1; $i <= 27; $i++) { ?>
                                <?php if ($i === (int)$warningData["月初日"]) { ?>
                                    <option value=<?= h(substr("0" . $i, -2, 2)) ?> selected><?= h($i) ?></option>
                                <?php } else { ?>
                                    <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                                <?php } // end if ?>
                            <?php } // end for ?>
                        </select>
                        日
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">週開始曜日</td>
                    <td colspan="3">
                        <select name="weekStartDay" id="weekStartDay">
                            <option value="0" <?php if ($warningData["週初曜日"] === "0") {
                                echo "selected";
                            } ?>>日
                            </option>
                            <option value="1" <?php if ($warningData["週初曜日"] === "1") {
                                echo "selected";
                            } ?>>月
                            </option>
                            <option value="2" <?php if ($warningData["週初曜日"] === "2") {
                                echo "selected";
                            } ?>>火
                            </option>
                            <option value="3" <?php if ($warningData["週初曜日"] === "3") {
                                echo "selected";
                            } ?>>水
                            </option>
                            <option value="4" <?php if ($warningData["週初曜日"] === "4") {
                                echo "selected";
                            } ?>>木
                            </option>
                            <option value="5" <?php if ($warningData["週初曜日"] === "5") {
                                echo "selected";
                            } ?>>金
                            </option>
                            <option value="6" <?php if ($warningData["週初曜日"] === "6") {
                                echo "selected";
                            } ?>>土
                            </option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">警告使用開始日</td>
                    <td colspan="3">
                        <?= $this->AspitFood->nengappi('warningStartDate', 0, 0, $warningData["警告使用開始日"], ['prependBlank' => true, 'unlimitedYear' => true, 'withoutWeek' => false]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">勤怠実績チェック</td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('performanceCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["勤怠チェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">シフトチェック</td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('shiftCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["シフトチェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">基本チェック</td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('commonCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["共通チェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">個別時間チェック</td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('workTimeCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["労働時間チェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">労基限度設定区分</td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('limitSettingKubun', ['0' => '労基限度の設定を行う', '1' => '労基限度を遵守する'], ['val' => $warningData["労基限度設定区分"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">日の労働時間チェック</td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('dailyWorkTimeCheckKubun', ['0' => '残業時間を含まない時間でチェック', '1' => '残業時間を含む時間でチェック'], ['val' => $warningData["日毎労働時間チェック区分"]]); ?>
                    </td>
                </tr>
            </table>
            <div class="padding"></div>
            <table id="criteriaTable2" class="criteria-table">
                <tbody>
                <?php if ($warningCategory): ?>
                    <tr>
                        <td class="center-text criteria-cell-label table-cell-center" colspan="4">
                            警告チェックの内容をカテゴリごとに選択する<br/>(選択された種類の警告が警告の対象となります）
                        </td>
                        <td class="center-text criteria-cell-label table-cell-center" colspan="1">カテゴリごとに警告メール<br/>送信対象を選択する
                        </td>
                    </tr>
                <?php endif; ?>

                <?php for ($i = 0;
                           $i < count($warningCategory);
                           $i++){ ?>
                <?php
                // カテゴリタイトルのRowSpanを指定(カテゴリ詳細ﾌﾗｸﾞによって変動)
                // + 勤怠実績チェック・シフトチェック・基本チェック・個別時間チェックが、全て しない の場合に非活性になるクラスに設定するかどうかを判定
                if ($warningCategory[$i]["カテゴリ詳細区分"] === "1") {
                    $titleRowSpanSub = 5;
                    $warningCategoryClassName = "";
                } else if ($warningCategory[$i]["カテゴリ詳細区分"] === "2") {
                    $titleRowSpanSub = 4;
                    $warningCategoryClassName = "WarningCategory";
                } else {
                    $titleRowSpanSub = 1;
                    $warningCategoryClassName = "WarningCategory";
                }

                // カテゴリタイトルのColSpanを指定(法令ﾌﾗｸﾞによって変動)
                if ($warningCategory[$i]["法令警告件数"] > $i) {
                    $titleColSpan = 2;
                } else {
                    $titleColSpan = 3;
                }
                ?>
                <?php if (($i <= 4 || $i >= 12) && $warningCategory[$i]["法令警告件数"] > 0)  { ?>
                    <tr>
                        <?php // 法令タイトル ?>
                        <?php if ($i === 0 && $warningCategory[$i]["法令警告件数"] > 0) { ?>
                            <td class="low-title criteria-cell-label" style="width:0" colspan="1"
                                rowspan="<?= h($titleRowSpan) ?>">
                                <span class="vertical-text">【 法令 】</span>
                            </td>
                        <?php } // end if ?>

                        <?php // カテゴリタイトル ?>
                        <td class="criteria-cell-label" colspan="<?= h((int)$titleColSpan - 1) ?>"
                            rowspan="<?= h($titleRowSpanSub) ?>">
                            <?= h($warningCategory[$i]["カテゴリ名称"]) ?>
                        </td>

                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>

                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                    </tr>
                    <?php } else { ?>
                    <tr>
                        <?php // 法令タイトル ?>
                        <?php if ($i === 0 && $warningCategory[$i]["法令警告件数"] > 0) { ?>
                            <td class="low-title criteria-cell-label" style="width:0" colspan="1"
                                rowspan="<?= h($titleRowSpan) ?>">
                                <span class="vertical-text">【 法令 】</span>
                            </td>
                        <?php } // end if ?>
                        <?php // カテゴリタイトル ?>
                        <td class="criteria-cell-label" colspan="2">
                            <?= h($warningCategory[$i]["カテゴリ名称"]) ?>
                            <span id="overTimeToggleButton" class="text-button ToggleButton">▼</span>
                        </td>

                        <td class="center-text cell-field table-cell-center" colspan="2">設定無</td>
                        <td class="center-text cell-field table-cell-center">設定有</td>
                    </tr>
                    <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2"></td>
                        <td class="criteria-cell-label table-cell-center" colspan="2">警告チェック</td>
                        <td class="criteria-cell-label table-cell-center">警告メール</td>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／１週間</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／２週間</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／４週間</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／１ヶ月</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／２ヶ月</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／３ヶ月</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">残業時間／１年間</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2"></td>
                        <td class="criteria-cell-label table-cell-center" colspan="3">１ヶ月の残業時間警告</td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">設定１</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">設定２</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">設定３</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>
                     <tr class="overtime-toggle-row_<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                        <td class="criteria-cell-label" colspan="2">設定４</td>
                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="center-text cell-field table-cell-center" colspan="2">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningCategory[$i]['カテゴリCD'] . ' warningCategoryCheck'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'], $option); ?>
                        </td>
                        <?php // チェックボックス(警告メール) ?>
                        <td class="center-text cell-field table-cell-center">
                            <input type="hidden" name="warningCategory_<?= h($warningCategory[$i]['カテゴリCD']) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_mail', $option); ?>
                        </td>
                     </tr>

                    <?php } // end if ?>


                <?php // チェックボックス(警告カテゴリ) ?>
                <?php if ($warningCategory[$i]["カテゴリ詳細区分"] === "1"){ ?>
                    <tr>
                        <td class="center-text criteria-cell-label table-cell-center" colspan="2">警告設定日数</td>
                        <td rowspan="4">※0の場合は未設定となります</td>
                    </tr>
                    <tr>
                        <td class="cell-field" colspan="2">
                            <span style="width:100px;">旅券(パスポート)</span>期限切れ
                            <?= $this->AspitFood->text('warningLimit_passport'
                                , 3
                                , ['class'  => 'numeric-3 input-alpha-num warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'
                                    , 'val' => $warningData['警告設定日数_パスポート'] > 0 ? $warningData['警告設定日数_パスポート'] : ""
                                ]); ?>日前
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-field" colspan="2">
                            <span style="width:100px;">入国査証(ビザ)</span>期限切れ
                            <?= $this->AspitFood->text('warningLimit_visa'
                                , 3
                                , ['class'  => 'numeric-3 input-alpha-num warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'
                                    , 'val' => $warningData['警告設定日数_ビザ'] > 0 ? $warningData['警告設定日数_ビザ'] : ""
                                ]); ?>日前
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-field" colspan="2">
                            <span style="width:100px;">在留期間</span>期限切れ
                            <?= $this->AspitFood->text('warningLimit_stay'
                                , 3
                                , ['class'  => 'numeric-3 input-alpha-num warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend'
                                    , 'val' => $warningData['警告設定日数_在留期間'] > 0 ? $warningData['警告設定日数_在留期間'] : ""
                                ]); ?>日前
                        </td>
                    </tr>
                <?php } else if ($warningCategory[$i]["カテゴリ詳細区分"] === "2"){ ?>
                    <tr>
                        <td class="center-text criteria-cell-label table-cell-center" colspan="2">人件費の金額</td>
                        <td rowspan="3">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="cell-field" colspan="2">
                            <input type="hidden" name="personalCostWarning_trafficCost" value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend', 'id' => 'personalCostWarning_trafficCost'];
                            if ((int)$warningData['人件費警告金額_交通費'] > 0) {
                                $option += ['checked' => true];
                            }
                            ?>
                            <label for="personalCostWarning_trafficCost">
                                <?= $this->AspitFood->checkbox('personalCostWarning_trafficCost', $option); ?>
                                交通費を人件費に含む
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td class="cell-field" colspan="2">
                            <input type="hidden" name="personalCostWarning_count" value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningCategory[$i]['カテゴリCD'] . '_depend', 'id' => 'personalCostWarning_count'];
                            if ((int)$warningData['人件費警告金額_ｶｳﾝﾄ金額'] > 0) {
                                $option += ['checked' => true];
                            }
                            ?>
                            <label for="personalCostWarning_count">
                                <?= $this->AspitFood->checkbox('personalCostWarning_count', $option); ?>
                                カウント金額を人件費に含む
                            </label>
                        </td>
                <tr>
                    <?php } // end if ?>

                    <input type="hidden" name="hidCategoryCode[]" value="<?= h($warningCategory[$i]['カテゴリCD']) ?>">
                    <?php } // end for ?>

                    <input type="hidden" id="hidWarningCategoryCount" name="hidWarningCategoryCounts"
                           value="<?= h(count($warningCategory)) ?>">

                <tr>
                    <td class="criteria-cell-label" colspan="2">留学生管理区分</td>
                    <td colspan="3">
                        <select name="kanriKubunPkey" id="kanriKubunPkey" class="width-full"></select>
                    </td>
                </tr>
            </table>
            <div class="padding"></div>
            <table id="criteriaTable2" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="5">警告メール設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">送信内容</td>
                    <td colspan="3">
                         <?= $this->AspitFood->radio('SendMailCheck', ['0' => '全て', '1' => '未送信分のみ'], ['class' => 'warningCheckYesNo', 'val' => $warningData["警告メール送信内容"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">送信タイミング</td>
                    <td colspan="3">
                      <div class="td-radio-status">
                        <?= $this->AspitFood->radio('warningMailTiming', ['0' => '毎回', '1' => '定期'], ['val' => $warningData['警告メール送信タイミング']]); ?><font class="mar-10"></font>１
                         <select name="warningMailDay" id="warningMailDay1" class="warningMailDay">
                             <option value="0"></option>
                             <?php for ($i = 1; $i <= 31; $i++) { ?>
                                     <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                             <?php } // end for ?>
                         </select><font class="mar-10">日</font>２
                         <select name="warningMailDay" id="warningMailDay2" class="warningMailDay">
                             <option value="0"></option>
                             <?php for ($i = 1; $i <= 31; $i++) { ?>
                                     <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                             <?php } // end for ?>
                         </select><font class="mar-10">日</font>３
                         <select name="warningMailDay" id="warningMailDay3" class="warningMailDay">
                             <option value="0"></option>
                             <?php for ($i = 1; $i <= 31; $i++) { ?>
                                     <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                             <?php } // end for ?>
                         </select><font class="mar-10">日</font>４
                         <select name="warningMailDay" id="warningMailDay4" class="warningMailDay">
                             <option value="0"></option>
                             <?php for ($i = 1; $i <= 31; $i++) { ?>
                                     <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                             <?php } // end for ?>
                         </select>日
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="5">警告メール送信先</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label" colspan="2">本部一括受け</td>
                    <td colspan="3">

                        <input
                                type="text" style="width:32%;" maxlength="100"
                                class="send-mail-address"
                                name="sendMailAddress[]"
                                id="sendMailAddress_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ']) ?>"
                        >
                        <input
                                type="text" style="width:32%;" maxlength="100"
                                class="send-mail-address"
                                name="sendMailAddress[]"
                                id="sendMailAddress_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ']) ?>"
                        >
                        <input
                                type="text" style="width:32%;" maxlength="100"
                                class="send-mail-address"
                                name="sendMailAddress[]"
                                id="sendMailAddress_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ']) ?>"
                        >
                    </td>
                </tr>
                <input type="hidden" id="hidSendMailKigyo_0" name="hidSendMailKigyo[]"
                       value="<?= h($mailDataList[0]['企業CD']) ?>">
                <input type="hidden" id="hidSendMailTenpo_0" name="hidSendMailTenpo[]"
                       value="<?= h($mailDataList[0]['店舗CD']) ?>">
                <?php if (count($mailDataList) > 1) { ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="5">
                            <div class"flexbox-flex-end">
                            <span>SVRメール送信先</span>
                            <span id="svrToggleButton" class="text-button ToggleButton">▼</span>
                            <div style="clear: both;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php $tmpKigyoName = ""; ?>
                    <?php for ($i = 1; $i < count($mailDataList); $i++) { ?>
                        <?php if ($fcmode === "1" && $tmpKigyoName !== $mailDataList[$i]["企業略称"]) { ?>
                            <tr class="svr-toggle-row display-none">
                                <td class="criteria-cell-label" colspan="5"><?= h($mailDataList[$i]["企業略称"]) ?></td>
                                <?php $tmpKigyoName = $mailDataList[$i]["企業略称"]; ?>
                            </tr>
                        <?php } // end if ?>
                        <tr class="svr-toggle-row display-none">
                            <td class="criteria-cell-label" colspan="2"><?= h($mailDataList[$i]["店舗名称"]) ?></td>
                            <td colspan="3">
                                <input
                                        type="text" style="width:99%;" maxlength="50"
                                        class="send-mail-address"
                                        name="sendMailAddress[]"
                                        id="sendMailAddress_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ"]) ?>"
                                >
                            </td>
                            <input type="hidden" id="hidSendMailKigyo_<?= h($i) ?>" name="hidSendMailKigyo[]"
                                   value="<?= h($mailDataList[$i]['企業CD']) ?>">
                            <input type="hidden" id="hidSendMailTenpo_<?= h($i) ?>" name="hidSendMailTenpo[]"
                                   value="<?= h($mailDataList[$i]['店舗CD']) ?>">
                        </tr>

                    <?php } // end for ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="5">
                            <div class"flexbox-flex-end">
                            <span>店舗単位</span>
                            <span id="tenpoToggleButton" class="text-button ToggleButton">▼</span>
                            <div style="clear: both;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php $tmpKigyoName = ""; ?>
                    <?php for ($i = 1; $i < count($mailDataList); $i++) { ?>
                        <?php if ($fcmode === "1" && $tmpKigyoName !== $mailDataList[$i]["企業略称"]) { ?>
                            <tr class="tenpo-toggle-row">
                                <td class="criteria-cell-label" colspan="5"><?= h($mailDataList[$i]["企業略称"]) ?></td>
                                <?php $tmpKigyoName = $mailDataList[$i]["企業略称"]; ?>
                            </tr>
                        <?php } // end if ?>
                        <tr class="tenpo-toggle-row display-none">
                            <td class="criteria-cell-label" colspan="2"><?= h($mailDataList[$i]["店舗名称"]) ?></td>
                            <td colspan="3">
                                <input
                                        type="text" style="width:99%;" maxlength="50"
                                        class="send-mail-address"
                                        name="sendMailAddress[]"
                                        id="sendMailAddress_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ"]) ?>"
                                >
                            </td>
                            <input type="hidden" id="hidSendMailKigyo_<?= h($i) ?>" name="hidSendMailKigyo[]"
                                   value="<?= h($mailDataList[$i]['企業CD']) ?>">
                            <input type="hidden" id="hidSendMailTenpo_<?= h($i) ?>" name="hidSendMailTenpo[]"
                                   value="<?= h($mailDataList[$i]['店舗CD']) ?>">
                        </tr>
                    <?php } // end for ?>

                <?php } // end if ?>
                </tbody>

            </table>
        </div>

        <input type="hidden" id="hidSendMailDataCount" name="hidSendMailDataCount"
               value="<?= h(count($mailDataList)) ?>">
        <input type="hidden" id="hidSelectedKanriKubun" name="hidSelectedKanriKubun"
               value="<?= h($warningData["留学生管理区分"]) ?>">
        <input type="hidden" id="hidKigyoChangeWorkPatternCount" name="hidKigyoChangeWorkPatternCount"
               value="<?= h($warningData["企業変形詳細ﾊﾟﾀｰﾝ件数"]) ?>">
        <input type="hidden" id="hidBeforeWorkType" name="hidBeforeWorkType" value="<?= h($warningData["変形労働"]) ?>">

        <?= $this->AspitFood->formEnd(); ?>

    <?php else : ?>
        <div id="messageContainer">
            <div class="flexbox-center">
                <span id="messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'movePageForm', 'type' => 'post']); ?>
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
<?= $this->AspitFood->formEnd(); ?>
