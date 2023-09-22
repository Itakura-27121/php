<?php
//インポート
use App\Common\Enum\UserType;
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
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($this->getAspitSession()->workUserType() === UserType::HONBU || $this->getAspitSession()->workUserType() === UserType::TENPO): ?>
    <li id="commandOpenWindowTMF210" class="text-button command-button display-none">食材<br>登録</li>
<?php endif; ?>
<?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
    <li id="commandOpenWindowTMF430" class="text-button command-button display-none">食材<br>登録</li>
<?php endif; ?>
<li id="commandLoadDataCopy" class="text-button command-button display-none">複写<br>登録</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">変更<br>履歴</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandOpenWindowTmf310" class="text-button command-button display-none">レシピ<br>マスタ</li>
<li id="commandLoadOutputLayer" class="text-button command-button display-none">規格書<br>出力</li>
<li id="commandUpdateConfirm" class="text-button command-button command-important display-none">確認</li>
<li id="commandDelete" class="text-button command-button display-none">削除</li>
<li id="commandUpdateTemp" class="text-button command-button command-important display-none">一時保存</li>
<li id="commandLoadDataBack" class="text-button command-button display-none">入力内容の<br>修正</li>
<li id="commandLoadDataNext" class="text-button command-button command-important display-none">次へ</li>
<li id="commandUpdate" class="text-button command-button command-important display-none">登録</li>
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
    <div id="step1" class="setting-step setting-step-current">（１）商品情報の入力</div>
    <div class="setting-step-arrow"></div>
    <div id="step2" class="setting-step">（２）入力内容の確認</div>
    <div class="setting-step-arrow"></div>
    <?php if ($this->getAspitSession()->workUserType() === UserType::MAKER): ?>
        <div id="step3" class="setting-step">（３）公開設定</div>
        <div class="setting-step-arrow"></div>
        <div id="step4" class="setting-step">（４）登録完了</div>
    <?php else: ?>
        <div id="step3" class="setting-step">（３）登録完了</div>
    <?php endif; ?>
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
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを「$this->element('名称')」で取り込むか、下記のように直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * TODO: エレメント使用は共通部品扱いとなります。Slackなどを通じて共通部品チームに確認を取ってください。
 */
?>
<div class="layer-description" id="description_enableSearchName">
    <div class="flexbox-space-between">
        <div class="title-main">「名称検索可否」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        サンプル画面(明細あり)で名称検索を有効にするかどうかを設定します
    </div>
</div>
<div class="layer-description" id="description_minAmount">
    <div class="flexbox-space-between">
        <div class="title-main">「数量最小値」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        サンプル画面(明細あり)で数量に設定可能な値の最小値を設定します
    </div>
</div>
<div class="layer-description" id="description_maxAmount">
    <div class="flexbox-space-between">
        <div class="title-main">「数量最大値」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        サンプル画面(明細あり)で数量に設定可能な値の最大値を設定します
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf021Form', 'type' => 'post', 'target' => 'windowFmf021', 'url' => $this->Url->build(['controller' => 'Fmf021', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf022Form', 'type' => 'post', 'target' => 'windowFmf022', 'url' => $this->Url->build(['controller' => 'Fmf022', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>


