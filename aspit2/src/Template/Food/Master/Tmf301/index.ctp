<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」のメニュー詳細初期表示画面のCTPファイル。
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
 * @var bool          $isChoai
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var string        $mode
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<!-- TODO 処理に応じて.removeClass("display-none")する　-->
<li id="commandShowCopy" class="text-button command-button display-none">複写登録</li>
<li id="commandConfirmDelete" class="text-button command-button display-none">削除確認</li>
<li id="commandLoadConfirm" class="text-button command-button display-none">次へ</li>
<li id="commandBackChange" class="text-button command-button display-none">入力内容の<br>修正</li>
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<li id="commandInsert" class="text-button command-button command-important display-none">登録</li>
<li id="commandBack" class="text-button command-button display-none">戻る</li>
<li id="commandDelete" class="text-button command-button command-important display-none">削除</li>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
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
<? // TODO 処理モードで制御する ?>
<div id="registerSteps" class="display-none flexbox-center">
    <span id="registerStepsInput"
          class="setting-step">（１）メニュー情報の入力</span>
    <span class="setting-step-arrow"></span>
    <span id="registerStepsConfirm"
          class="setting-step">（２）入力内容の確認</span>
    <span class="setting-step-arrow"></span>
    <span id="registerStepsComplete"
          class="setting-step">（３）登録完了</span>
</div>
<div id="deleteSteps" class="display-none flexbox-center">
        <span id="deleteStepsConfirm"
              class="setting-step">（１）食材情報の確認</span>
    <span class="setting-step-arrow"></span>
    <span id="deleteStepsComplete"
          class="setting-step">（２）削除完了</span>
</div>
<div id="messageThinContainer">
    <div class="flexbox-center">
        <span id="messageTextShowRefer" class="message-text notice-message display-none">
            修正を行う場合は、以下の「内容を修正する」ボタンを押してください。
        </span>
        <span id="messageTextCompletion" class="message-text notice-message display-none">
            <!-- TODO:処理モード毎に表示される文言を変更  -->
            <? //= 処理モード === 'update' ? '更新' : 処理モード === 'insert' ? '登録' : '削除' ?>
            が完了しました。
        </span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
        <div id="dataArea">
        </div>
        <?php /*▲▲▲ 明細ブロック ▲▲▲*/ ?>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_enableSearchGenkaAgainCalcTaxKubun">
    <div class="flexbox-space-between">
        <div class="title-main">「原価再計算用税区分」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        再計算押下時の計算で使用する売価を税込・税抜で計算してから原価・原価率を求めます。
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /* 編集画面用 */ ?>
<?php $this->addSearchLayerList('gyotai'); ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
