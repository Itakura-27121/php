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
 * @var mixed[]       $searchFormData
 * @version Rev 18.11.30 No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version Rev 24.3.8 V2A9-276 有休管理新機能の追加（s-1106） by 吉田
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">履歴<br>レイヤ</li>
<li id="commandMoveToTmf610" class="text-button command-button">従業員<br>マスタ</li>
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

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'name' => 'searchForm', 'enctype' => 'multipart/form-data', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                送信ファイル
            </td>
            <td>
                <input type="file" id="uploadFile" name="uploadFile" alt="参照" class="width-full">
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($fcmode)]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTmf610Form', 'type' => 'post', 'url' => '/food/master/tmf610' . ($isPopup ? '?popup=1' : '')]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTmf611Form', 'type' => 'post', 'url' => '/food/master/tmf610?fcmode=1' . ($isPopup ? '&popup=1' : '')]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf320Form', 'type' => 'post', 'url' => '/food/kintai/tbf320' . ($isPopup ? '?popup=1' : '')]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf321Form', 'type' => 'post', 'url' => '/food/kintai/tbf320?fcmode=1' . ($isPopup ? '&popup=1' : '')]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionUpload" class="request-action-button text-button">
        送信
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

