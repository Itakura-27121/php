<?php
//インポート
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode;
use App\Common\Enum\UserType;
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の初期表示のCTPファイル。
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
 * @var array         $requestData
 * @var array         $settingList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.11.19 V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 高柳
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
    <li id="commandOpenWindowTmf210" class="text-button command-button display-none">食材<br>登録</li>
<?php endif; ?>
<?php /* 企業食材マスタから遷移してきた場合、食材登録ボタン非表示 */ ?>
<?php if ($this->getAspitSession()->workUserType() === UserType::HONBU && $requestData['shiiresakiShokuzaiCode'] === ''): ?>
    <li id="commandOpenWindowTmf430" class="text-button command-button display-none">食材<br>登録</li>
<?php endif; ?>
<li id="commandLoadDataCopy" class="text-button command-button display-none">複写<br>登録</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">変更<br>履歴</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$this->isTablet()): ?>
    <li id="commandOpenWindowTmf310" class="text-button command-button display-none">レシピ<br>マスタ</li>
<?php endif; ?>
<?php if (!$this->isTablet()): ?>
    <li id="commandLoadOutputLayer" class="text-button command-button display-none">規格書<br>出力</li>
<?php endif; ?>
<?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE || $this->getAspitSession()->workUserType() === UserType::MAKER): ?>
    <li id="commandLoadPublish" class="text-button command-button display-none">公開<br>設定</li>
<?php endif; ?>
<li id="commandUpdateConfirm" class="text-button command-button command-important display-none">確認</li>
<li id="commandDelete" class="text-button command-button display-none">削除</li>
<li id="commandUpdateTemp" class="text-button command-button command-important display-none">一時保存</li>
<li id="commandLoadDataBack" class="text-button command-button display-none">入力内容の<br>修正</li>
<li id="commandLoadDataNext" class="text-button command-button command-important display-none">次へ</li>
<li id="commandUpdate" class="text-button command-button command-important display-none">登録</li>
<li id="commandUpdatePublish" class="text-button command-button command-important display-none">登録</li>
<li id="commandUpdateShonin" class="text-button command-button command-important display-none">承認</li>
<li id="commandLoadRejectLayer" class="text-button command-button display-none">却下</li>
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
<div id="stepContainer" class="flexbox-center display-none">
    <div id="step1" class="setting-step setting-step-current"></div>
    <div class="setting-step-arrow"></div>
    <div id="step2" class="setting-step"></div>
    <div class="setting-step-arrow"></div>
    <div id="step3" class="setting-step"></div>
    <div class="setting-step-arrow"></div>
    <div id="step4" class="setting-step"></div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'requestForm', 'type' => 'post']); ?>
<?php foreach ($requestData as $name => $value): ?>
    <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?= $this->AspitFood->formEnd(); ?>
<?php /* Jsで利用する */ ?>
<input type="hidden" id="workUserType" value="<?= h($this->getAspitSession()->workUserType()) ?>"/>
<?php foreach ($settingList as $name => $value): ?>
    <input type="hidden" id="setting_<?= h($name) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_category">
    <div class="flexbox-space-between">
        <div class="title-main">「<span></span>」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text"></div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /* JICFSカテゴリ選択レイヤの追加 */ ?>
<?php $this->addModuleJsList('Safety', 'SearchLayer'); ?>
<?= $this->Form->create(null, ['id' => 'formJicfsSearchLayer', 'url' => '/food/api/sf-jicfs-search-layer/index', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<?php /* 業者食材マスタ遷移Form */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'tmf210', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="makerCode" value="">
<input type="hidden" name="makerPrivateCode" value="">
<input type="hidden" name="kyotuShohinCode" value="">
<input type="hidden" name="defaultShokuzaiName" value="">
<input type="hidden" name="shohinNameLong" value="">
<input type="hidden" name="shohinNameKana" value="">
<input type="hidden" name="FDBFLG" value="<?= h($requestData['isMaker'] ? '1' : '0') ?>">
<input type="hidden" name="TBLFLG" value="<?= h($requestData['kigyoCode'] > '0' ? '1' : '0') ?>">
<input type="hidden" name="shoriMode" value="<?= h(ShokuzaiMasterShoriMode::INSERT_WITH_FDB) ?>">
<?= $this->AspitFood->formEnd(); ?>

<?php /* レシピマスタ遷移Form */ ?>
<?php /* 「seniSyokuzaiCodeFrom」：ASP基準なので特例。カンマ区切り可。*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTmf310Form', 'type' => 'post', 'target' => 'windowTmf310', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm/tmf310/default.asp']); ?>
<input type="hidden" name="seniSyokuzaiCodeFrom" value="">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 企業食材マスタ遷移Form */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTmf430Form', 'type' => 'post', 'target' => 'windowTmf430', 'url' => $this->Url->build(['controller' => 'tmf430', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="makerCode" value="">
<input type="hidden" name="makerPrivateCode" value="">
<input type="hidden" name="kyotuShohinCode" value="">
<input type="hidden" name="defaultShokuzaiName" value="">
<input type="hidden" name="shohinNameLong" value="">
<input type="hidden" name="shohinNameKana" value="">
<input type="hidden" name="FDBFLG" value="<?= h($requestData['isMaker'] ? '1' : '0') ?>">
<input type="hidden" name="TBLFLG" value="<?= h($requestData['kigyoCode'] > '0' ? '1' : '0') ?>">
<input type="hidden" name="shoriMode" value="<?= h(ShokuzaiMasterShoriMode::INSERT_WITH_FDB) ?>">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 商品情報変更履歴（商品情報登録）遷移Form */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf021Form', 'type' => 'post', 'target' => 'windowFmf021', 'url' => $this->Url->build(['controller' => 'fmf021', '_base' => false])]); ?>
<input type="hidden" name="dataType" value="">
<input type="hidden" name="comCode" value="">
<input type="hidden" name="makerCode" value="">
<input type="hidden" name="makerPrivateCode" value="">
<input type="hidden" name="commonItemCode" value="">
<input type="hidden" name="hideQuality" value="">
<input type="hidden" name="hidePrice" value="">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 入力不備一覧（商品情報登録）遷移Form */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf022Form', 'type' => 'post', 'target' => 'windowFmf022', 'url' => $this->Url->build(['controller' => 'fmf022', '_base' => false])]); ?>
<input type="hidden" name="createDateTime" value="">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 画像ファイルダウンロードForm */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<input type="hidden" name="createDateTime" value="">
<input type="hidden" name="approvedRequestId" value="">
<input type="hidden" name="gyoshaCode" value="">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="makerCode" value="">
<input type="hidden" name="makerPrivateCode" value="">
<input type="hidden" name="commonShohinCode" value="">
<input type="hidden" name="imageKubun" value="">
<input type="hidden" name="fileCode" value="">
<input type="hidden" name="tableType" value="">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 規格書ダウンロードForm */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadPdfForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadPdf', '_base' => false])]); ?>
<input type="hidden" name="tempFileName" value="">
<input type="hidden" name="fileName" value="">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 商品情報承認一覧遷移Form */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf240Form', 'type' => 'get', 'target' => 'windowFmf240', 'url' => $this->Url->build(['controller' => 'Fmf240', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="autoSearchDefault" value="1">
<input type="hidden" name="notShonin" value="0">
<input type="hidden" name="radioShoninUser" value="0">
<input type="hidden" name="makerPrivateCode" value="">
<input type="hidden" name="commonShohinCode" value="">
<?= $this->AspitFood->formEnd(); ?>
