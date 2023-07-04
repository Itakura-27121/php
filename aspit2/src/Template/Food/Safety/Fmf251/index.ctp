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
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandInsert" class="text-button command-button command-important">登録</li>
<li id="commandDelete" class="text-button command-button">削除</li>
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
                <?= $this->AspitFood->text('shoninRouteCode', 30); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>承認ルート名</span>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </td>
            <td>
                <?= $this->AspitFood->text('shoninRouteName', 30); ?>
            </td>
        </tr>
        <tr class="shoninStepArea">
            <td class="criteria-cell-label step-head">
                <span>1段階目</span>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </td>
            <td class="step-body">
                <span><?= h($settingList['承認段階ユーザ']) ?></span>
                <div id="actionStepModify_1" class="shonin-modify-button text-button display-none">
                    変更
                </div>
                <div id="actionStepDelete_1" class="shonin-delete-button text-button display-none">
                    削除
                </div>
                <div id="actionStepAdd_1" class="shonin-add-button text-button">
                    追加
                </div>
            </td>
        </tr>
        <?php /* ▼▼▼ TODO: ログオンユーザによる表示分岐 */ ?>
        <?php if ($settingList['名称検索可否']): ?>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    承認依頼先設定
                </td>
            </tr>
            <tr class="shoninOrderArea">
                <td class="criteria-cell-label">
                    承認依頼先ユーザ情報
                </td>
                <td>
                    <span><?= h($settingList['数量最大値']) ?></span>
                    <div id="actionOrderModify" class="shonin-modify-button text-button display-none">
                        変更
                    </div>
                    <div id="actionOrderDelete" class="shonin-delete-button text-button display-none">
                        削除
                    </div>
                    <div id="actionOrderAdd" class="shonin-add-button text-button">
                        追加
                    </div>
                </td>
            </tr>
        <?php endif; /*▲▲▲ ログインユーザによる表示分岐 ▲▲▲*/ ?>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>



