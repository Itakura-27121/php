<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Enum\ExtJsLib;

/**
 * 「仕入先自社管理食材マスタ」の初期表示画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

//ｶﾅ自動入力
$this->addExtJsLib(ExtJsLib::AUTO_KANA);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandShiiresakiDuplicate" class="text-button command-button display-none">仕入先<br>複写登録</li>
<li id="commandDuplicate" class="text-button command-button display-none">複写登録</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandNext" class="text-button command-button command-important display-none">次へ</li>
<li id="commandConfirmInput" class="text-button command-button command-important display-none">入力内容<br>の確認</li>
<li id="commandConfirmDelete" class="text-button command-button display-none">削除確認</li>
<li id="commandCorrect" class="text-button command-button display-none">入力内容<br>の修正</li>
<li id="commandBack" class="text-button command-button display-none">戻る</li>
<li id="commandDelete" class="text-button command-button command-important display-none">削除</li>
<li id="commandInsert" class="text-button command-button command-important display-none">登録</li>
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>

<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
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

<div id="stepCount" class="title-remaining-step display-none"></div>
<div id="stepContainer" class="flexbox-center display-none">
    <div id="step1" class="setting-step step-1 setting-step-current">（１）食材情報の入力</div>
    <div class="setting-step-arrow step-1"></div>
    <div id="step2" class="setting-step step-2">（２）入力内容の確認</div>
    <div class="setting-step-arrow step-2"></div>
    <div id="step3" class="setting-step">（３）登録完了</div>
</div>

<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="referContainer" class="register-information display-none">
    <div id="actionEditData" class="shokuzai-input-button text-button">内容を修正する</div>
</div>
<div id="completeContainer" class="register-information display-none">
    <div id="actionConfirmData" class="shokuzai-input-button text-button">登録内容の確認</div>
    <div id="endMessage">登録内容は以下の通りです。</div>
</div>
<div id="dataArea"></div>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div id="layerInformationContainer" class="layer-container layer-container-1 display-none">
    <div id="layerContainer_information" class="">
        <div class="flexbox-space-between">
            <div class="title-main">「<span id="layerInformationLabel"></span>」の説明</div>
            <div>
                <div id="actionCloseLayer_information" class="layer-closer-1 layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div id="messageContainer_information">
            <div class="description-text">
                <span id="layerInformationText"></span>
            </div>
        </div>
    </div>
</div>
<div id="layerInformationBackground" class="layer-background display-none"></div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'requestForm', 'type' => 'post']); ?>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
<?= $this->AspitFood->formEnd(); ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<?= $this->AspitFood->hidden('workComCode', ['id' => 'workComCode', 'value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('originalMessage', ['id' => 'originalMessage']) ?>

<?php /* ファイルアップロードレイヤの追加 */ ?>
<?php $this->addModuleJsList('Master', 'ShokuzaiFileUpload'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_FILE_UPLOAD_LOAD_LAYER', 'Master', 'ShokuzaiFileUpload', 'loadLayer'); ?>

<?php /* 「仕入先複写登録」コマンド用 仕入先食材マスタへの引継情報 */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'tmf210', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="commandId">
<input type="hidden" name="shiiresakiShokuzaiCode">
<input type="hidden" name="shiiresakiShokuzaiName">
<input type="hidden" name="shiiresakiShokuzaiKana">
<input type="hidden" name="kigyoShokuzaiCode">
<input type="hidden" name="kigyoShokuzaiName">
<input type="hidden" name="kigyoShokuzaiKana">
<input type="hidden" name="kikaku">
<input type="hidden" name="kikakuKana">
<input type="hidden" name="handlingDateStart">
<input type="hidden" name="handlingDateEnd">
<input type="hidden" name="temperatureZone">
<input type="hidden" name="itemInfoKanriKubun">
<input type="hidden" name="JANCode">
<input type="hidden" name="attachmentFile1">
<input type="hidden" name="attachmentFileName1">
<input type="hidden" name="attachmentFile2">
<input type="hidden" name="attachmentFileName2">
<input type="hidden" name="attachmentFile3">
<input type="hidden" name="attachmentFileName3">
<?= $this->AspitFood->formEnd(); ?>

<?php //「食材選択」ボタン用*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openFmf030Form', 'type' => 'post', 'target' => 'windowFmf030', 'url' => $this->Url->build(['controller' => 'fmf030', 'prefix' => 'food/safety', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="fromTransName" value="fmf220">
<?= $this->AspitFood->hidden('hidGyosyaCd', ['id' => 'fmf030ShiiresakiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidSelectKigyoCd', ['id' => 'fmf030SelectKigyoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidShokuzaiCd', ['id' => 'fmf030ShiiresakiShokuzaiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidShokuzaiNm', ['id' => 'fmf030ShiiresakiShokuzaiName', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->hidden('workComCode', ['id' => 'workComCode', 'value' => $this->getAspitSession()->workComCode()]) ?>

