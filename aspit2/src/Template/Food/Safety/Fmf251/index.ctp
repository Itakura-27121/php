<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報承認ルート登録」の商品情報承認ルート登録のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important">登録</li>
<li id="commandUpdate" class="text-button command-button">削除</li>
<li id="commandUpdate" class="text-button command-button command-important">更新</li>


<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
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

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" colspan="2">
                承認担当者設定
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認ルートコード
            </td>
            <td>
                <?= $this->AspitFood->text('protoName', 30); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>承認ルート名</span>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </td>
            <td>
                <?= $this->AspitFood->text('protoName', 30); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>1段階目</span>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </td>
            <td>
                <span><?= h($settingList['数量最大値']) ?></span>
                <div id="actionModify" class="shonin-step-modify-button text-button">
                    変更
                </div>
                <div id="actionDelete" class="shonin-step-delete-button text-button">
                    削除
                </div>
                <div id="actionAdd" class="shonin-step-modify-button text-button">
                    追加
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" colspan="2">
                承認依頼先設定
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認依頼先ユーザ情報
            </td>
            <td>
                <span><?= h($settingList['数量最大値']) ?></span>
                <div id="actionModify" class="shonin-step-modify-button text-button">
                    変更
                </div>
                <div id="actionDelete" class="shonin-step-delete-button text-button">
                    削除
                </div>
                <div id="actionAdd" class="shonin-step-modify-button text-button">
                    追加
                </div>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>



