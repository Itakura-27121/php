<?php
//インポート
use App\Common\Utility\DateTimeUtility;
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
 * @var string        $resultMessage
 * @var mixed[]       $changeWorkMaster
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 22.2.3  No.298 従業員ごとに変形労働(週・月)を設定したい（s-1137） 新規作成 by 松尾
 * @version  Rev 23.10.30 V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 松本
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandChangeWorkSetting" class="text-button command-button">変形労働<br>基本設定</li>
<li id="commandChangeWorkPatternSetting" class="text-button command-button">変形労働<br>パターン<br>設定</li>
<li id="commandChangeWorkPatternSelect" class="text-button command-button">変形労働<br>パターン<br>選択</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$resultMessage): ?>
    <li id="commandKintaiMaster" class="text-button command-button">勤怠基本<br>マスタ</li>
    <li id="commandWarningSetting" class="text-button command-button">警告<br>設定</li>
    <li id="commandUpdate" class="text-button command-button command-important">更新</li>
<?php endif; ?>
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
    </div>
</div>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_monthlyLimitTimeSetting">
    <div class="flexbox-space-between">
        <div class="title-main">「月変形における月所定時間設定」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        月変形における月所定時間は以下の単位で設定が可能です。<br>
        <br>
        【企業単位】<br>
        企業を対象にした設定。「勤怠基本マスタ」画面の『所定時間・所定日数』にて設定。<br>
        【従業員区分単位】<br>
        社員、PA毎を対象にした設定。「変形労働マスタ」画面の『変形労働パターン設定』で設定、『変形労働パターン選択』にて適用する業態もしくは店舗を選択。<br>
        【従業員単位】<br>
        従業員毎を対象にした設定。「従業員マスタ」画面の『所定時間・日数』にて設定。<br>
        <br>
        ■全単位設定を適用<br>
        【企業単位】【従業員区分単位】【従業員単位】の全単位設定が有効化されます。<br>
        設定の有効順は以下のとおりです。<br>
        <br>
        ①従業員マスタの月所定時間を確認<br>
        　⇒①がある場合は従業員マスタの月所定時間を適用（但し対象月が空白の場合は②へ）<br>
        　　⇒①がない場合は②へ<br>
        ②従業員マスタの研修・警告タブにある『変形労働ﾊﾟﾀｰﾝ登録』項目にて登録の有無を確認<br>
        　⇒②がある場合は変形労働マスタの対象の変形労働パターン設定の内容を適用(但し対象月が空白の場合は④へ）<br>
        　　⇒②がない場合は③へ<br>
        ③変形労働マスタの変形労働パターン選択を確認<br>
        　⇒③がある場合は変形労働パターン設定＆変形労働パターン選択の内容を適用（但し対象月が空白の場合は④へ）<br>
        　　⇒③がない場合は④へ<br>
        ④勤怠基本マスタの月所定時間を適用<br>
        <br>
        ■従業員単位設定を使用しない<br>
        【従業員単位】の設定が適用されません。<br>
        設定の有効順は以下のとおりです。<br>
        <br>
        ①従業員マスタの研修・警告タブにある『変形労働ﾊﾟﾀｰﾝ登録』項目にて登録の有無を確認<br>
        　⇒①がある場合は変形労働マスタの対象の変形労働パターン設定の内容を適用（但し対象月が空白の場合は③へ）<br>
        　　⇒①がない場合は以下<br>
        ②変形労働マスタの変形労働パターン選択を確認<br>
        　⇒②がある場合は変形労働パターン設定＆変形労働パターン選択の内容を適用（但し対象月が空白の場合は③へ）<br>
        　　⇒②がない場合は③へ<br>
        ③勤怠基本マスタの月所定時間を適用<br>
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php if (!$resultMessage): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
    <div id="resultContainer">
        <div id="actionResetInput" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    変形労働種別
                </td>
                <td>
                    <?= $this->AspitFood->radio('changeWorkType', ['1' => '変形労働なし', '2' => '週変形', '3' => '月変形'], ['val' => h($changeWorkMaster['変形労働種別'])]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    適用期間
                </td>
                <td>
                    <?= $this->AspitFood->nengappi('changeApplyDateFrom', 0, 0, h($changeWorkMaster['月変形適用開始日']), ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('changeApplyDateTo', 0, 0, h($changeWorkMaster['月変形適用終了日']), ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        月変形における月所定時間設定
                        <input type="hidden" class="id" value="description_monthlyLimitTimeSetting">
                    </label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('MonthlyLimitTimeSettingKubun', [1 => '企業設定、および従業員設定を適用する', 2 => '企業設定のみ適用する'], ['val' => h($changeWorkMaster['月所定時間設定区分'])]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    週開始曜日
                </td>
                <td>
                    <?= ($changeWorkMaster['週初曜日'] === '-1') ? '' : DateTimeUtility::WEEKDAYS[$changeWorkMaster['週初曜日']] ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    留学生管理区分
                </td>
                <td>
                    <?= $this->AspitFood->select('kanriKubun', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        </table>
        <table id="noteContent" class="criteria-table">
            <tr>
                <td class="criteria-cell-label table-cell-center">
                    留意事項
                </td>
            </tr>
            <tr>
                <td>
                    <?= $this->element('text_changeWorkNoteContent') ?>
                </td>
            </tr>
        </table>
        <div class="flexbox-center">
            <label for="confirmFlag">
                <?= $this->AspitFood->checkbox('confirmFlag', ['id' => 'confirmFlag']) ?>
                <span class="notice-message">上記の留意事項を確認しました</span>
            </label>
        </div>
        <table id="supplementaryExplanation" class="criteria-table">
            <tr>
                <td class="criteria-cell-label table-cell-center">
                    補足説明
                </td>
            </tr>
            <tr>
                <td>
                    <?= $this->element('text_changeWorkSupplementaryExplanation') ?>
                </td>
            </tr>
        </table>
    </div>
    <?= $this->AspitFood->hidden('yearStartMonth', ['val' => '1']); ?><?php //TODO:[M_変形労働基本設定].[年開始月]現在使用していないので、再度使うか項目削除まで退避 ?>
    <?= $this->AspitFood->hidden('monthStartDay', ['val' => '1']); ?><?php //TODO:[M_変形労働基本設定].[月開始日]現在使用していないので、再度使うか項目削除まで退避 ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->hidden('hidBeforeWorkType', ['val' => h($changeWorkMaster['変形労働種別'])]); ?>
    <?= $this->AspitFood->hidden('hidChangeWorkPatternCount', ['val' => h($changeWorkMaster['変形労働ﾊﾟﾀｰﾝ件数'])]); ?>
<?php else : ?>
    <div id="messageContainer">
        <div class="flexbox-center">
            <span id="messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
<?php endif; ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'movePageForm', 'type' => 'post']); ?>
<?= $this->AspitFood->formEnd(); ?>
