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
                    <td class="criteria-cell-label">変形労働種別</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('changeWorkType', ['0' => '標準', '1' => '週変形', '2' => '月変形', '3' => '年変形'], ['val' => $warningData["変形労働"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">年開始月</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('yearStartMonth', range(1,12), ['val' => $warningData["年初日"]]); ?>
                        月
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">月開始日</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('monthStartDay', range(1,27), ['val' => $warningData["月初日"]]); ?>
                        日
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">週開始曜日</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->select('weekStartDay',["日", "月", "火", "水", "木", "金", "土"], ['val' => $warningData["週初曜日"]]); ?>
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
            <table id="mainTable_2" class="border-table">
                <tbody>
                <?php if ($warningCategory): ?>
                    <tr>
                        <td class="center-text criteria-cell-label table-cell-center" colspan="3">
                            警告チェックの内容を選択する<br/>(選択された種類の警告が警告の対象となります）
                        </td>
                        <td class="center-text criteria-cell-label table-cell-center" >警告メール<br/>送信対象を選択する
                        </td>
                    </tr>
                <?php endif; ?>

                <?php
                //▽法令のチェック・ココから▽
                $warningCategoryCount = count($warningCategory);
                ?>
                <?php for ($i = 0; $i < $warningCategoryCount; $i++): ?>
                    <?php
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
                        <?php //TODO:identificationCode_SQL Line815 ?>
                        <?php // 法令タイトル ?>
                        <?php if ($i === 0 && $warningCategory[$i]["法令警告件数"] > 0) { ?>
                            <td id="rawLabelCell" class="low-title criteria-cell-label"
                                rowspan="<?= h($titleRowSpan+1) ?>">
                                <span>【 法令 】</span>
                            </td>
                        <?php } // end if ?>

                        <?php // カテゴリタイトル ?>
                        <td class="criteria-cell-label warning-category-cell">
                            <?= h($warningCategory[$i]["カテゴリ名称"]) ?>
                            <input type="hidden" name="identificationCode_<?= h($i) ?>" value="<?= h($warningCategory[$i]['警告識別CD']) ?>">
                        </td>

                        <?php // チェックボックス(警告カテゴリ) ?>
                        <td class="cell-plain table-cell-center warning-check-cell">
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
                        <td class="cell-plain table-cell-center warning-check-cell">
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
                <?php endfor; ?>
                <?php //△法令のチェック・ココまで△ ?>
                <?php //▽通常警告のチェック・ココから▽ ?>
                <?php
                $warningDetailsCount = count($warningDetails);
                ?>
                <?php for ($i = 0; $i < $warningDetailsCount; $i++): ?>
                <tr class="overtime-bottom">
                    <?php if ($warningDetails[$i]["カテゴリCDキーブレイク"] === '1') { ?>
                    <td class="criteria-cell-label" colspan="2">
                        <div class="flexbox-space-between" id="overtimeToggleRowBottom">
                            <?= h($warningDetails[$i]["カテゴリ名称"]) ?>
                            <input type="hidden" name="identificationCode_<?= h($i) ?>" value="<?= h($warningDetails[$i]['警告識別CD']) ?>">
                            <?= $this->AspitFood->toggleTriangleIcons('overtimeToggleRowBottom_' . $warningDetails[$i]['カテゴリCD']) ?>
                            <input type="hidden" name="overtimeToggleRowBottom" value="<?= $warningDetails[$i]['カテゴリCD']  ?>">
                        </div>
                    </td>
                    <td class="cell-plain table-cell-center mail-check-text1-<?= $warningDetails[$i]['カテゴリCD']  ?>">
                        <?= h($warningDetails[$i]["フラグ"]) ?></td>
                    <td class="cell-plain table-cell-center mail-check-text2-<?= $warningDetails[$i]['カテゴリCD']  ?>"><?= h($warningDetails[$i]["メールフラグ"]) ?></td>
                </tr>
                <tr id="overtimeToggleRow" class="overtime-toggle-row-<?= $warningDetails[$i]['カテゴリCD']  ?> display-none">
                    <td class="criteria-cell-label" colspan="2"></td>
                    <td class="criteria-cell-label table-cell-center">警告チェック</td>
                    <td class="criteria-cell-label table-cell-center ">警告メール</td>
                </tr>
                    <?php } // end if ?>
                <tr class="overtime-toggle-row-<?= $warningDetails[$i]['カテゴリCD']  ?> display-none">
                    <td class="criteria-cell-label" colspan="2">
                        <span class="mal-10">
                        <?= h($warningDetails[$i]["警告略称"]) ?></span>
                        <input type="hidden" name="identificationIndicator" value="<?= $warningDetails[$i]['識別区分']  ?>">
                        <input type="hidden" name="identificationCode_<?= h($i) ?>" value="<?= $warningDetails[$i]['警告識別CD']  ?>">
                    </td>

                    <?php // チェックボックス(項目詳細カテゴリ) ?>
                    <td class="cell-plain table-cell-center mail-check1">
                        <input type="hidden" name="warningCategory_<?= h($warningDetails[$i]['警告識別CD']) ?>"
                               value="0">
                        <?php $option = ['class' => $warningCategoryClassName . ' chkChkWarningCategory_' . $warningDetails[$i]['警告識別CD'] . ' warningCategoryCheck'];
                        if ((int)$warningDetails[$i]['警告フラグ'] > 0) {
                            $option += ['checked' => 'true'];
                        }
                        ?>
                        <?= $this->AspitFood->checkbox('warningCategory_' . $warningDetails[$i]['警告識別CD'], $option); ?>
                    </td>

                    <?php // チェックボックス(警告メール) ?>
                    <td class="cell-plain table-cell-center mail-check2">
                        <input type="hidden" name="warningCategory_<?= h($warningDetails[$i]['警告識別CD']) ?>_mail"
                               value="0">
                        <?php $option = ['class' => $warningCategoryClassName . ' warningCategory_' . $warningDetails[$i]['警告識別CD'] . '_depend'];
                        if ((int)$warningDetails[$i]['警告メール送信フラグ'] > 0) {
                            $option += ['checked' => 'true'];
                        }
                        ?>
                        <?= $this->AspitFood->checkbox('warningCategory_' . $warningDetails[$i]['警告識別CD'] . '_mail', $option); ?>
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
                    <td class="criteria-cell-label">人件費の金額</td>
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
                    <td class="criteria-cell-label" rowspan="3">警告設定日数</td>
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
                    <td class="criteria-cell-label">送信内容</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('warningMail', ['0' => '全て', '1' => '未送信分のみ'], ['class' => 'warningCheckYesNo', 'val' => $warningData["警告メール送信内容"]]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">送信タイミング</td>
                    <td class="cell-plain td-radio-status">
                            <?= $this->AspitFood->radio('warningMailTiming', ['0' => '毎回', '1' => '定期'], ['val' => $warningData['警告メール送信タイミング']]); ?>
                         <span class="mar-10"></span>１
                        <?php for ($i = 1; $i <= 4; $i++) { ?>
                            <?php
                            $setDays = $warningData['警告メール送信設定日'.$i];
                            if ($setDays > 0) {
                             // TODO:後から解決   array_push($setDays,[$warningData['警告メール送信設定日'.$i]]);
                                ?>
                        <select name="warningMailDay" id="warningMailDay1" class="warningMailDay">
                            <?php for ($i = 1; $i <= 31; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                            <?php } // end for ?>
                            <input type="hidden" name="warningMailDay1" value="<?= $warningData['警告メール送信設定日1']  ?>">
                        </select>
                            <span class="mar-10">日</span>２
                        <select name="warningMailDay" id="warningMailDay2" class="warningMailDay">
                                    <option value="0" <?php if ($warningData['警告メール送信設定日2'] === "") {
                                        echo "selected";
                                    } ?>>
                                    </option>
                            <?php for ($i = 1; $i <= 31; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                            <?php } // end for ?>
                            <input type="hidden" name="warningMailDay2" value="<?= $warningData['警告メール送信設定日2']  ?>">
                        </select><span class="mar-10">日</span>３
                        <select name="warningMailDay" id="warningMailDay3" class="warningMailDay">
                            <option value="0"></option>
                            <?php for ($i = 1; $i <= 31; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                            <?php } // end for ?>
                            <input type="hidden" name="warningMailDay3" value="<?= $warningData['警告メール送信設定日3']  ?>">
                        </select><span class="mar-10">日</span>４
                        <select name="warningMailDay" id="warningMailDay4" class="warningMailDay">
                            <option value="0"></option>
                            <?php for ($i = 1; $i <= 31; $i++) { ?>
                                <option value=<?= h(substr("0" . $i, -2, 2)) ?>><?= h($i) ?></option>
                            <?php } // end for ?>
                            <input type="hidden" name="warningMailDay4" value="<?= $warningData['警告メール送信設定日4']  ?>">
                        </select>日
                            <?php } //end if ?>
                        <?php } // end for  ?>

                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="3">警告メール送信先</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">本部一括受け</td>
                    <td class="cell-plain">
                        <input
                                type="text" style="width:32%;" maxlength="50"
                                class="send-mail-address"
                                name="sendMailAddress1_0"
                                id="sendMailAddress1_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ']) ?>"
                        >
                        <input
                                type="text" style="width:32%;" maxlength="50"
                                class="send-mail-address"
                                name="sendMailAddress2_0"
                                id="sendMailAddress2_0"
                                value="<?= h($mailDataList[0]['送信先ｱﾄﾞﾚｽ2']) ?>"
                        >
                        <input
                                type="text" style="width:32%;" maxlength="50"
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
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="3">
                    <div class=flexbox-flex-end">
                        <span>SVRメール送信先</span>
                        <span class="ToggleButton">
                        <?= $this->AspitFood->toggleTriangleIcons('svrToggleRowBottom') ?>
                        </span><div style="clear: both;"></div>
                    </div>
                    <?php for ($i = 0; $i < count($svrMailDataList); $i++) { ?>
                        <tr class="svr-toggle-row display-none">
                            <td class="criteria-cell-label"><?= h($svrMailDataList[$i]["ﾕｰｻﾞ名"]) ?></td>
                            <td class="cell-plain">
                                <input
                                        type="text" style="width:99%;" maxlength="50"
                                        class="send-mail-address"
                                        name="svrSendAddress_"
                                        id="svrSendAddress_<?= h($i) ?>"
                                        value="<?= h($svrMailDataList[$i]["送信先ｱﾄﾞﾚｽ"]) ?>"
                                >
                            </td>
                            <?php } // end for ?>
                        </tr>

                <?php //▽店舗送信先ココから▽ ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="3">
                            <?php if (count($mailDataList) > 1) { ?>
                            <span class="tenpo-toggle-label">店舗単位</span>
                            <span class="ToggleButton">
                                <?= $this->AspitFood->toggleTriangleIcons('tenpoToggleRowBottom') ?>
                            </span><div style="clear: both;"></div>
                        </td>
                    </tr>
                    <?php $tmpKigyoName = ""; ?>
                    <?php for ($i = 1; $i < count($mailDataList); $i++) { ?>
                        <?php if ($fcmode === "1" && $tmpKigyoName !== $mailDataList[$i]["企業略称"]) { ?>
                            <tr class="tenpo-toggle-row">
                                <td class="criteria-cell-label"><?= h($mailDataList[$i]["企業略称"]) ?></td>
                                <?php $tmpKigyoName = $mailDataList[$i]["企業略称"]; ?>
                            </tr>
                        <?php } // end if ?>
                        <tr class="tenpo-toggle-row display-none">
                            <td class="criteria-cell-label"><?= h($mailDataList[$i]["店舗名称"]) ?></td>
                            <td class="cell-plain">
                                <input
                                        type="text" style="width:32%;" maxlength="50"
                                        class="send-mail-address"
                                        name="sendMailAddress1_<?= h($i) ?>"
                                        id="sendMailAddress1_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ"]) ?>"
                                >
                                <input
                                        type="text" style="width:32%;" maxlength="50"
                                        class="send-mail-address"
                                        name="sendMailAddress2_<?= h($i) ?>"
                                        id="sendMailAddress2_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ2"]) ?>"
                                >
                                <input
                                        type="text" style="width:32%;" maxlength="50"
                                        class="send-mail-address"
                                        name="sendMailAddress3_<?= h($i) ?>"
                                        id="sendMailAddress3_<?= h($i) ?>"
                                        value="<?= h($mailDataList[$i]["送信先ｱﾄﾞﾚｽ3"]) ?>"
                                >
                            <input type="hidden" id="hidSendMailKigyo_<?= h($i) ?>" name="hidSendMailKigyo_<?= h($i) ?>"
                                   value="<?= h($mailDataList[$i]['企業CD']) ?>">
                            <input type="hidden" id="hidSendMailTenpo_<?= h($i) ?>" name="hidSendMailTenpo_<?= h($i) ?>"
                                   value="<?= h($mailDataList[$i]['店舗CD']) ?>">
                            </td>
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


