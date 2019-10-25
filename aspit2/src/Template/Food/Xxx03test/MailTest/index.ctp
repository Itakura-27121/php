<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 */
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">メール送信テスト</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'sendForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header">
        送信入力内容
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td></td>
                <td class="criteria-cell-label table-cell-center">
                    メールアドレス
                </td>
                <td class="criteria-cell-label table-cell-center">
                    表示名（省略可）
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    送信元
                </td>
                <td>
                    <?= $this->AspitFood->text('from', 50, ['class' => 'alphabet width-full', 'val' => 'aspit@cosmicb.co.jp']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('fromName', 50, ['class' => 'width-full', 'val' => 'ASPIT管理者']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    返信先（省略可）
                </td>
                <td>
                    <?= $this->AspitFood->text('replyTo', 50, ['class' => 'alphabet width-full']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('replyToName', 50, ['class' => 'width-full']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    送信先（TO）
                </td>
                <td>
                    <?= $this->AspitFood->text('to', 50, ['class' => 'alphabet width-full']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('toName', 50, ['class' => 'width-full']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    CC
                </td>
                <td>
                    <?= $this->AspitFood->text('cc', 50, ['class' => 'alphabet width-full']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('ccName', 50, ['class' => 'width-full']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    BCC
                </td>
                <td>
                    <?= $this->AspitFood->text('bcc', 50, ['class' => 'alphabet width-full']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('bccName', 50, ['class' => 'width-full']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    件名
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->text('subject', 50, ['class' => 'width-full']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メール本文
                </td>
                <td colspan="2">
                    <?= $this->AspitFood->textarea('body', 6, ['class' => 'width-full']); ?>
                </td>
            </tr>
        </table>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-center">
    <div id="actionSend" class="request-action-button text-button">
        送信
    </div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
