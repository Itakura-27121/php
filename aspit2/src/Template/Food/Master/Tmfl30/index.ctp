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
 * @var mixed[]       $svrMailDataList
 * @var mixed[]       $warningCategory
 * @var mixed[]       $warningDetails
 * @var int           $titleRowSpan
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var string        $useWarningFlg
 */

/**
 * ゼロパディングを考慮したkey-value型の連番配列を生成する
 *
 * @param int $start 開始値
 * @param int $end   終了値
 * @param int $digit 桁数
 * @return array key-value型の連番配列( `{ [01] => 1 ,[02] => 2, [03] => 3}` のような配列)
 */
function rangeZeroPad(int $start, int $end, int $digit)
{
    $option = [];
    for ($xIdx = $start; $xIdx <= $end; $xIdx++) {
        $option[sprintf("%0000{$digit}d", $xIdx)] = $xIdx;
    }
    return $option;
}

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

            <?php /*▼ メインテーブル１（基本的な設定項目）ココから ▼*/ ?>
            <table id="mainTable_1" class="border-table main-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label first-col">変形労働種別</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('changeWorkType', ['0' => '標準', '1' => '週変形', '2' => '月変形', '3' => '年変形'], ['val' => $warningData["変形労働"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">年開始月</td>
                    <td class="cell-plain">
                        <?php $defaultValue = substr($warningData["年初日"], 0, 2); ?>
                        <?= $this->AspitFood->select('yearStartMonth', rangeZeroPad(1, 12, 2), ['val' => $defaultValue]); ?>
                        月
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">月開始日</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('monthStartDay', rangeZeroPad(1, 27, 2), ['val' => sprintf("%02d", $warningData["月初日"])]); ?>
                        日
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">週開始曜日</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('weekStartDay', ["日", "月", "火", "水", "木", "金", "土"], ['val' => $warningData["週初曜日"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">警告使用開始日</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->nengappi('warningStartDate', 0, 0, $warningData["警告使用開始日"], ['prependBlank' => true, 'unlimitedYear' => true, 'withoutWeek' => false]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">勤怠実績チェック</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('performanceCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["勤怠チェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">シフトチェック</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('shiftCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["シフトチェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">基本チェック</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('commonCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["共通チェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">個別時間チェック</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('workTimeCheck', ['0' => 'しない', '1' => 'する'], ['class' => 'warningCheckYesNo', 'val' => $warningData["労働時間チェック"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">労基限度設定区分</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('limitSettingKubun', ['0' => '労基限度の設定を行う', '1' => '労基限度を遵守する'], ['val' => $warningData["労基限度設定区分"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">日の労働時間チェック</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('dailyWorkTimeCheckKubun', ['0' => '残業時間を含まない時間でチェック', '1' => '残業時間を含む時間でチェック'], ['val' => $warningData["日毎労働時間チェック区分"]]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <?php /*▲ メインテーブル１（基本的な設定項目）ココまで ▲*/ ?>
            <?php /*▼ メインテーブル２（警告チェック設定な項目）ココから ▼*/ ?>
            <table id="mainTable_2" class="main-table border-table">
                <tbody>
                <?php if ($warningCategory): ?>
                    <tr>
                        <td class="center-text criteria-cell-label table-cell-center" colspan="3">
                            警告チェックの内容を選択する<br/>(選択された種類の警告が警告の対象となります）
                        </td>
                        <td class="center-text criteria-cell-label table-cell-center">警告メール<br/>送信対象を選択する
                        </td>
                    </tr>
                <?php endif; ?>

                <?php
                //▽法令のチェック・ココから▽
                $warningCategoryCount = count($warningCategory);
                ?>
                <?php for ($i = 0; $i < $warningCategoryCount; $i++): ?>
                    <?php
                    // TODO : 以下は条件分岐不要。整理すべき。
                    // カテゴリタイトルのRowSpanを指定(カテゴリ詳細ﾌﾗｸﾞによって変動)
                    // + 勤怠実績チェック・シフトチェック・基本チェック・個別時間チェックが、全て しない の場合に非活性になるクラスに設定するかどうかを判定
                    if ($warningCategory[$i]["識別区分"] === "0") {
                        $titleRowSpanSub = 5;
                        $warningCategoryClassName = "";

                    } else {
                        $titleRowSpanSub = 1;
                        $warningCategoryClassName = "WarningCategory";
                    }
                    ?>
                    <tr>
                        <?php // 法令タイトル ?>
                        <?php if ($i === 0 && $warningCategoryCount > 0) { ?>
                            <td id="rawLabelCell" class="low-title criteria-cell-label first-col"
                                rowspan="<?= h($warningCategoryCount) ?>">
                                <span>【 法令 】</span>
                            </td>
                        <?php } // end if ?>

                        <?php // カテゴリタイトル ?>
                        <td class="criteria-cell-label second-col">
                            <?= h($warningCategory[$i]["カテゴリ名称"]) ?>
                            <input type="hidden" name="identificationIndicator_<?= h($i) ?>"
                                   value="<?= h($warningCategory[$i]['識別区分']) ?>">
                            <input type="hidden" name="warningCategory_<?= h($i) ?>"
                                   value="<?= h($warningCategory[$i]['警告識別CD']) ?>">
                        </td>

                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="cell-plain table-cell-center warning-check-cell third-col">
                            <input type="hidden" name="warningCategory_<?= h($i) ?>"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategoryCheck warning-select-checkbox'];
                            if ((int)$warningCategory[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $i, $option); ?>
                        </td>

                        <?php // チェックボックス(警告メール) ?>
                        <td class="cell-plain table-cell-center warning-check-cell">
                            <input type="hidden" name="warningCategory_<?= h($i) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . "warning-mail-checkbox"];
                            if ((int)$warningCategory[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . $i . '_mail', $option); ?>
                            <input type="hidden" name="identificationCode_<?= h($i) ?>"
                                   value="<?= $warningCategory[$i]['警告識別CD'] ?>">
                        </td>
                    </tr>
                <?php endfor; ?>
                <?php //△法令のチェック・ココまで△ ?>
                <?php //▽通常警告のチェック・ココから▽ ?>
                <?php
                $warningDetailsCount = count($warningDetails);
                ?>
                <?php for ($i = 0; $i < $warningDetailsCount; $i++): ?>
                    <tr class="overtime-button">
                    <?php if ($warningDetails[$i]["カテゴリCDキーブレイク"] === '1') { ?>
                        <td class="criteria-cell-label" colspan="2">
                            <div class="flexbox-space-between" id="overtimeToggleRowButton">
                                <?= h($warningDetails[$i]["カテゴリ名称"]) ?>
                                <input type="hidden" name="warningCategory_<?= h($i + $warningCategoryCount) ?>"
                                       value="<?= h($warningDetails[$i]['警告識別CD']) ?>">
                                <?= $this->AspitFood->toggleTriangleIcons('ToggleRowButton_' . $warningDetails[$i]['カテゴリCD']) ?>
                                <input type="hidden" class="row-suffix" value="<?= $warningDetails[$i]['カテゴリCD'] ?>">
                            </div>
                        </td>
                        <td class="cell-plain table-cell-center mail-check-text1-<?= $warningDetails[$i]['カテゴリCD'] ?>">
                            <span id="spanWarningSettingsExistsLabel_<?= $warningDetails[$i]['カテゴリCD'] ?>">
                                <?= h($warningDetails[$i]["警告設定有フラグ"] == "1" ? "設定有" : "設定無"); ?>
                            </span>
                        </td>
                        <td class="cell-plain table-cell-center mail-check-text2-<?= $warningDetails[$i]['カテゴリCD'] ?>">
                            <span id="spanWarningMailSettingsExistsFlg_<?= $warningDetails[$i]['カテゴリCD'] ?>">
                                <?= h($warningDetails[$i]["警告メール送信設定有フラグ"] == "1" ? "設定有" : "設定無"); ?>
                            </span>
                            <span id="spanWarningMailSettingsExistsFlg_<?= $warningDetails[$i]['カテゴリCD'] ?>"></span>
                        </td>
                        </tr>
                        <tr class="toggle-row-<?= h($warningDetails[$i]['カテゴリCD']) ?> display-none">
                            <td class="detail-toggle-down criteria-cell-label" colspan="2"></td>
                            <td class="detail-toggle-down criteria-cell-label table-cell-center">警告チェック</td>
                            <td class="detail-toggle-down criteria-cell-label table-cell-center ">警告メール</td>
                        </tr>
                    <?php } // end if ?>
                    <tr class="toggle-row-<?= h($warningDetails[$i]['カテゴリCD']) ?> display-none">
                        <td class="detail-toggle-down criteria-cell-label" colspan="2">
                        <span class="mal-10">
                        <?= h($warningDetails[$i]["警告略称"]) ?></span>
                            <input type="hidden" name="identificationIndicator_<?= h($i + $warningCategoryCount) ?>"
                                   value="<?= $warningDetails[$i]['識別区分'] ?>">
                            <input type="hidden" name="identificationCode_<?= h($i + $warningCategoryCount) ?>"
                                   value="<?= $warningDetails[$i]['警告識別CD'] ?>">
                        </td>

                        <?php // チェックボックス(項目詳細カテゴリ) ?>
                        <td class="cell-plain table-cell-center mail-check1">
                            <input type="hidden" name="warningCategory_<?= h($i + $warningCategoryCount) ?>" value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warningCategoryCheck warning-select-checkbox warning-detail-checkbox'];
                            if ((int)$warningDetails[$i]['警告フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . ($i + $warningCategoryCount), $option); ?>
                            <input type="hidden" class="warning-checkbox-category-code"
                                   value="<?= $warningDetails[$i]['カテゴリCD'] ?>"/>
                        </td>

                        <?php // チェックボックス(警告メール) ?>
                        <td class="cell-plain table-cell-center mail-check2">
                            <input type="hidden" name="warningCategory_<?= h($i + $warningCategoryCount) ?>_mail"
                                   value="0">
                            <?php $option = ['class' => $warningCategoryClassName . ' warning-mail-checkbox warning-detail-checkbox'];
                            if ((int)$warningDetails[$i]['警告メール送信フラグ'] > 0) {
                                $option += ['checked' => 'true'];
                            }
                            ?>
                            <?= $this->AspitFood->checkbox('warningCategory_' . ($i + $warningCategoryCount) . '_mail', $option); ?>
                            <input type="hidden" class="warning-checkbox-category-code"
                                   value="<?= $warningDetails[$i]['カテゴリCD'] ?>"/>
                        </td>
                    </tr>
                <?php endfor; ?>
                <?php //△通常警告のチェック・ココまで△ ?>

                </tbody>
            </table>
            <?php /*▲ メインテーブル２（警告チェック設定な項目）ココまで ▲*/ ?>
            <?php /*▼ メインテーブル３（補助的な設定項目）ココから ▼*/ ?>
            <table id="mainTable_3" class="border-table main-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label first-col">人件費の金額</td>
                    <td class="cell-plain">
                        <input type="hidden" name="personalCostWarning_trafficCost" value="0">
                        <?php $option = ['class' => $warningCategoryClassName, 'id' => 'personalCostWarning_trafficCost'];
                        if ((int)$warningData['人件費警告金額_交通費'] > 0) {
                            $option += ['checked' => true];
                        }
                        ?>
                        <label for="personalCostWarning_trafficCost">
                            <?= $this->AspitFood->checkbox('personalCostWarning_trafficCost', $option); ?>
                            交通費を人件費に含む
                        </label>
                        <input type="hidden" name="personalCostWarning_count" value="0">
                        <?php $option = ['class' => $warningCategoryClassName, 'id' => 'personalCostWarning_count'];
                        if ((int)$warningData['人件費警告金額_ｶｳﾝﾄ金額'] > 0) {
                            $option += ['checked' => true];
                        }
                        ?>
                        <label for="personalCostWarning_count">
                            <?= $this->AspitFood->checkbox('personalCostWarning_count', $option); ?>
                            カウント金額を人件費に含む
                        </label>
                        <input type="hidden" id="hidWarningCategoryCount" name="hidWarningCategoryCounts"
                               value="<?= h(count($warningCategory)) ?>">
                        <input type="hidden" id="hidWarningDetailsCount" name="hidWarningDetailsCounts"
                               value="<?= h(count($warningDetails)) ?>">
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label multiple-lines-text first-col" rowspan="3">
                        外国人の就労における必要書類の有効期限の<br/>警告設定日数<br/>(※0の場合は未設定となります)
                    </td>
                    <td class="cell-plain">
                        <span style="width:100px;">旅券(パスポート)</span>期限切れ
                        <?= $this->AspitFood->text('warningLimit_passport'
                            , 3
                            , ['class'  => 'numeric-3 input-alpha-num'
                                , 'val' => $warningData['警告設定日数_パスポート'] > 0 ? $warningData['警告設定日数_パスポート'] : ""
                            ]); ?>日前
                    </td>
                </tr>
                <tr>
                    <td class="cell-plain">
                        <span style="width:100px;">入国査証(ビザ)</span>期限切れ
                        <?= $this->AspitFood->text('warningLimit_visa'
                            , 3
                            , ['class'  => 'numeric-3 input-alpha-num'
                                , 'val' => $warningData['警告設定日数_ビザ'] > 0 ? $warningData['警告設定日数_ビザ'] : ""
                            ]); ?>日前
                    </td>
                </tr>
                <tr>
                    <td class="cell-plain">
                        <span style="width:100px;">在留期間</span>期限切れ
                        <?= $this->AspitFood->text('warningLimit_stay'
                            , 3
                            , ['class'  => 'numeric-3 input-alpha-num'
                                , 'val' => $warningData['警告設定日数_在留期間'] > 0 ? $warningData['警告設定日数_在留期間'] : ""
                            ]); ?>日前
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">留学生管理区分</td>
                    <td class="cell-plain">
                        <select name="kanriKubunPkey" id="kanriKubunPkey" class="width-full"></select>
                    </td>
                </tr>
                </tbody>
            </table>
            <?php /*▲ メインテーブル３（補助的な設定項目）ココまで ▲*/ ?>
            <?php /*▼ メインテーブル４（警告メール設定）ココから ▼*/ ?>
            <table id="mainTable_4" class="border-table main-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="3">警告メール設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label first-col">送信内容</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('warningMail', ['0' => '全て', '1' => '未送信分のみ'], ['class' => 'warningCheckYesNo', 'val' => $warningData["警告メール送信内容"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">送信タイミング</td>
                    <td class="cell-plain td-radio-status">
                        <?= $this->AspitFood->radio('warningMailTiming', ['0' => '毎回', '1' => '定期'], ['val' => $warningData['警告メール送信タイミング']]); ?>
                        <span class="mar-10"></span>１
                        <?= $this->AspitFood->numberselect("warningMailDay1", range(1, 31), ['class' => 'warningMailDay', 'val' => $warningData['警告メール送信設定日1']]) ?>
                        <span class="mar-10">日</span>２
                        <?= $this->AspitFood->select("warningMailDay2", [0 => ''] + range(0, 31), ['class' => 'warningMailDay', 'val' => $warningData['警告メール送信設定日2']]) ?>
                        <span class="mar-10">日</span>３
                        <?= $this->AspitFood->select("warningMailDay3", [0 => ''] + range(0, 31), ['class' => 'warningMailDay', 'val' => $warningData['警告メール送信設定日3']]) ?>
                        <span class="mar-10">日</span>４
                        <?= $this->AspitFood->select("warningMailDay4", [0 => ''] + range(0, 31), ['class' => 'warningMailDay', 'val' => $warningData['警告メール送信設定日4']]) ?>
                        <span class="mar-10">日</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="3">警告メール送信先</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">本部一括受け</td>
                    <td class="cell-plain">
                        <input
                                type="text" style="width:32%;" maxlength="100"
                                class="send-mail-address"
                                name="sendMailAddress1_0"
                                id="sendMailAddress1_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ']) ?>"
                        >
                        <input
                                type="text" style="width:32%;" maxlength="100"
                                class="send-mail-address"
                                name="sendMailAddress2_0"
                                id="sendMailAddress2_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ2']) ?>"
                        >
                        <input
                                type="text" style="width:32%;" maxlength="100"
                                class="send-mail-address"
                                name="sendMailAddress3_0"
                                id="sendMailAddress3_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ3']) ?>"
                        >
                        <input type="hidden" id="hidSendMailKigyo_0" name="hidSendMailKigyo_0"
                               value="<?= h($mailDataList[0]['企業CD']) ?>">
                        <input type="hidden" id="hidSendMailTenpo_0" name="hidSendMailTenpo_0"
                               value="<?= h($mailDataList[0]['店舗CD']) ?>">
                    </td>
                </tr>
                <?php //▽SVRメール送信先ココから▽ ?>
                <?php if (count($svrMailDataList) > 0): ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="3">
                            <div class="flexbox-space-between">
                                <div style="clear: both;"></div>
                                <div>SVRメール送信先</div>
                                <?= $this->AspitFood->toggleTriangleIcons('ToggleRowButton_svr') ?>
                            </div>
                            <input type="hidden" class="row-suffix" value="svr">
                            <input type="hidden" name="hidSendSvrMailDataCount"
                                   value="<?= h(count($svrMailDataList)) ?>">
                        </td>
                    </tr>
                    <?php for ($i = 0; $i < count($svrMailDataList); $i++): ?>
                        <tr class="toggle-row-svr display-none">
                            <td class="detail-toggle-down criteria-cell-label"><?= h($svrMailDataList[$i]["ﾕｰｻﾞ名"]) ?></td>
                            <td class="cell-plain">
                                <input type="text" style="width:99%;" maxlength="100" class="send-mail-address"
                                       name="hidSvrMail_SendAddress_<?= h($i) ?>"
                                       id="hidSvrMail_SendAddress_<?= h($i) ?>"
                                       value="<?= h($svrMailDataList[$i]["送信先ｱﾄﾞﾚｽ"]) ?>">
                                <input type="hidden" name="hidSvrMail_KigyoCode_<?= h($i) ?>"
                                       value="<?= h($svrMailDataList[$i]["企業CD"]) ?>">
                                <input type="hidden" name="hidSvrMail_SvrUserId_<?= h($i) ?>"
                                       value="<?= h($svrMailDataList[$i]["ﾛｸﾞｲﾝﾕｰｻﾞID"]) ?>">
                            </td>
                        </tr>
                    <?php endfor; ?>
                <?php endif; ?>

                <?php //▽店舗送信先ココから▽ ?>
                <?php if (count($mailDataList) > 1) { ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="3">
                            <div class="flexbox-space-between">
                                <div style="clear: both;"></div>
                                <div>店舗単位</div>
                                <?= $this->AspitFood->toggleTriangleIcons('ToggleRowButton_tenpo') ?>
                            </div>
                            <input type="hidden" class="row-suffix" value="tenpo">
                            <input type="hidden" name="hidSendMailDataCount" value="<?= h(count($mailDataList)) ?>">
                        </td>
                    </tr>
                    <?php $tmpKigyoName = ""; ?>
                    <?php for ($i = 1; $i < count($mailDataList); $i++) { ?>
                        <?php if ($fcmode === "1" && $tmpKigyoName !== $mailDataList[$i]["企業略称"]) { ?>
                            <tr class="toggle-row-tenpo display-none">
                                <td class="criteria-cell-label" colspan="2"><?= h($mailDataList[$i]["企業略称"]) ?></td>
                                <?php $tmpKigyoName = $mailDataList[$i]["企業略称"]; ?>
                            </tr>
                        <?php } // end if ?>
                        <tr class="toggle-row-tenpo display-none">
                            <td class="detail-toggle-down criteria-cell-label"><?= h($mailDataList[$i]["店舗名称"]) ?></td>
                            <td class="cell-plain">
                                <input
                                        type="text" style="width:32%;" maxlength="100"
                                        class="send-mail-address"
                                        name="sendMailAddress1_<?= h($i) ?>"
                                        id="sendMailAddress1_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ"]) ?>"
                                >
                                <input
                                        type="text" style="width:32%;" maxlength="100"
                                        class="send-mail-address"
                                        name="sendMailAddress2_<?= h($i) ?>"
                                        id="sendMailAddress2_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ2"]) ?>"
                                >
                                <input
                                        type="text" style="width:32%;" maxlength="100"
                                        class="send-mail-address"
                                        name="sendMailAddress3_<?= h($i) ?>"
                                        id="sendMailAddress3_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ3"]) ?>"
                                >
                                <input type="hidden" id="hidSendMailKigyo_<?= h($i) ?>"
                                       name="hidSendMailKigyo_<?= h($i) ?>" value="<?= h($mailDataList[$i]['企業CD']) ?>">
                                <input type="hidden" id="hidSendMailTenpo_<?= h($i) ?>"
                                       name="hidSendMailTenpo_<?= h($i) ?>" value="<?= h($mailDataList[$i]['店舗CD']) ?>">
                            </td>
                        </tr>
                    <?php } // end for ?>
                <?php } // end if ?>
                </tbody>
            </table>
        </div>

        <input type="hidden" id="hidSelectedKanriKubun" name="hidSelectedKanriKubun"
               value="<?= h($warningData["留学生管理区分"]) ?>">
        <input type="hidden" id="hidKigyoChangeWorkPatternCount" name="hidKigyoChangeWorkPatternCount"
               value="<?= h($warningData["企業変形詳細ﾊﾟﾀｰﾝ件数"]) ?>">
        <input type="hidden" id="hidBeforeWorkType" name="hidBeforeWorkType" value="<?= h($warningData["変形労働"]) ?>">

        <?= $this->AspitFood->formEnd(); ?>

    <?php else: ?>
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


