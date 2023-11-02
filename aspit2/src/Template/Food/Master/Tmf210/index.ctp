<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 仕入先食材マスタではASP互換の名前を使っているためスペルチェックしない
 */

//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 初期表示画面（タイトルなどの枠）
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
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var array         $mainTitleSelect
 * @var array         $subTitleSelect
 * @var int           $titleSelect
 * @var string        $hideCommandConfirmSetting
 *
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成（原案） by 吉村
 * @version  Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） by 川村
 */

//ｶﾅ自動入力
$this->addExtJsLib(ExtJsLib::AUTO_KANA);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandCheckHistory" class="text-button command-button display-none">食材変更<br>履歴表示</li>
<li id="commandDuplicate" class="text-button command-button display-none">複写登録</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandConfirmSetting" class="text-button command-button display-none">設定状況<br>確認</li>
<li id="commandNext" class="text-button command-button command-important display-none">次へ</li>
<li id="commandConfirmInput" class="text-button command-button command-important display-none">入力内容の<br>確認</li>
<li id="commandConfirmCancelDelete" class="text-button command-button display-none">削除予定<br>解除確認</li>
<li id="commandConfirmDelete" class="text-button command-button display-none">削除確認</li>
<li id="commandUpdateKigyoInfo" class="text-button command-button display-none">企業情報<br>上書更新</li>
<li id="commandCorrect" class="text-button command-button display-none">入力内容の<br>修正</li>
<li id="commandBack" class="text-button command-button display-none">戻る</li>
<li id="commandRequest" class="text-button command-button command-important display-none">申請</li>
<li id="commandDelete" class="text-button command-button display-none">削除</li>
<li id="commandCancelDelete" class="text-button command-button display-none">削除予定<br>解除</li>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-flex-start">
    <div class="title-insert <?= $titleSelect ? "" : "display-none"; ?>">
        <div class="title-main"><?= h($mainTitleSelect["Insert"]); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitleSelect["Insert"])); ?></div>
    </div>
    <div class="title-update <?= $titleSelect ? "display-none" : ""; ?>">
        <div class="title-main"><?= h($mainTitleSelect["Update"]); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitleSelect["Update"])); ?></div>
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
<div id="autoNumberErrorMessageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="autoNumberErrorMessageText" class="notice-message"></span>
    </div>
</div>
<div class="register-information">
    <div id="actionEditData" class=" shokuzai-input-button text-button display-none">内容を修正する</div>
</div>
<div id="deleteInfo" class="register-information shokuzai-description-delete display-none">
    【注意】本食材は、<span id="deleteDate_information">YYYY年MM月DD日</span>に削除する予定の食材です。<br>
    削除予定を解除する場合は「削除予定解除」ボタン、すぐに削除する場合は「削除」ボタンを押してください。
</div>
<div id="completeInfo" class="register-information display-none">
    <div id="actionConfirmData" class=" shokuzai-input-button text-button">登録内容の確認</div>
    <div id="actionToOrderBookMaster" class=" shokuzai-input-button text-button display-none">オーダーブックマスタ（食材指定）へ
    </div>
    <div class="flexbox-center">
        <span id="disableToOrderBookMasterMessage" class="notice-message display-none">テスト</span>
    </div>
    <div id="endMessage">登録内容は以下の通りです。</div>
</div>
<div id="resultContainer">
</div>
<?php /* 検索レイヤJSはあらかじめ指定しておく */ ?>
<?php $this->addSearchLayerList('kigyo'); ?>
<?php $this->addSearchLayerList('daibunrui'); ?>
<?php $this->addSearchLayerList('chubunrui'); ?>
<?php $this->addSearchLayerList('unit'); ?>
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

<?php /* ファイルアップロードレイヤの追加 */ ?>
<?php $this->addModuleJsList('Master', 'ShokuzaiFileUpload'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_FILE_UPLOAD_LOAD_LAYER', 'Master', 'ShokuzaiFileUpload', 'loadLayer'); ?>

<?php //ポップアップ用*/ ?>
<?php //食材選択（食の安心画面）用*/ ?>
<?php // TODO:食の安心リニューアルにより削除予定?>
<?php /* $this->AspitFood->formCreate(NULL, ['id'  => 'popupFormFmf030', 'type' => 'post', 'target' => 'popupFmf030',
                                        'url' => AspitPath::getBaseUrlOfAsp() . '/safetyfood/fm/fmf030/defaultkanren.asp']); ?>
<?= $this->AspitFood->hidden('hidGyosyaCd', ['id' => 'fmf030ShiiresakiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidSelectKigyoCd', ['id' => 'fmf030SelectKigyoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidShokuzaiCd', ['id' => 'fmf030ShiiresakiShokuzaiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidTransFlg', ['id' => 'fmf030TransFlag', 'value' => '1']) ?>
<?= $this->AspitFood->hidden('hidShokuzaiNm', ['id' => 'fmf030ShiiresakiShokuzaiName', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); */?>

<?php //食材選択（食の安心画面）用*/ ?>
<?php //TODO:FMF030の製造で必要とのことなので仮で追加*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'popupFormFmf030', 'type' => 'post', 'target' => 'popupFmf030', 'url' => $this->Url->build(['controller' => 'fmf030', 'prefix' => 'food/safety', '_base' => false])]); ?>
    <input type="hidden" name="popup" value="1">
    <?= $this->AspitFood->hidden('hidGyosyaCd', ['id' => 'fmf030ShiiresakiCode', 'value' => '']) ?>
    <?= $this->AspitFood->hidden('hidSelectKigyoCd', ['id' => 'fmf030SelectKigyoCode', 'value' => '']) ?>
    <?= $this->AspitFood->hidden('hidShokuzaiCd', ['id' => 'fmf030ShiiresakiShokuzaiCode', 'value' => '']) ?>
    <?= $this->AspitFood->hidden('hidTransFlg', ['id' => 'fmf030TransFlag', 'value' => '1']) ?>
    <?= $this->AspitFood->hidden('hidShokuzaiNm', ['id' => 'fmf030ShiiresakiShokuzaiName', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?php //変更履歴用*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'popupFormTmf211', 'type' => 'post', 'target' => 'popupTmf211',
                                        'url' => $this->Url->build(['controller' => 'tmf211/', 'action' => 'index', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('shokuzaiId', ['id' => 'tmf211ShokuzaiId', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?php //食材設定状況確認用*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'popupFormTmfk20', 'type' => 'post', 'target' => 'popupTmfk20',
                                        'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp']); ?>
<?= $this->AspitFood->hidden('hidStartMode', ['id' => 'tmfk20StartMode', 'value' => '2']) ?>
<?= $this->AspitFood->hidden('hidPopupMotoId', ['id' => 'tmfk20PopupMotoId', 'value' => 'tmf210']) ?>
<?= $this->AspitFood->hidden('hidKensakuKijunKubun', ['id' => 'tmfk20KensakuKijunKubun', 'value' => '1']) ?>
<?= $this->AspitFood->hidden('hidKigyoCd', ['id' => 'tmfk20KigyoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidKigyoShokuzaiCd', ['id' => 'tmfk20KigyoShokuzaiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidShiiresakiShokuzaiCd', ['id' => 'tmfk20ShiiresakiShokuzaiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidSearchExecuteFlg', ['id' => 'tmfk20SearchExecuteFlag', 'value' => '1']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?php //店舗毎単価設定用*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'popupFormTmf212', 'type' => 'post', 'target' => 'popupTmf212',
                                        'url' => $this->Url->build(['controller' => 'tmf212/', 'action' => 'index', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('createDateTime_tmf210', ['id' => 'tmf212CreateDateTime', 'value' => $requestData['createDateTime']]) ?>
<?= $this->AspitFood->hidden('shoriMode', ['id' => 'tmf212ShoriMode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('shoriPhase', ['id' => 'tmf212ShoriPhase', 'value' => '']) ?>
<?= $this->AspitFood->hidden('shokuzaiId', ['id' => 'tmf212ShokuzaiId', 'value' => '']) ?>
<?= $this->AspitFood->hidden('shiiresakiShokuzaiCode', ['id' => 'tmf212ShiiresakiShokuzaiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('shiiresakiShokuzaiName', ['id' => 'tmf212ShiiresakiShokuzaiName', 'value' => '']) ?>
<?= $this->AspitFood->hidden('kigyoCode', ['id' => 'tmf212KigyoCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('applyStartDate', ['id' => 'tmf212ApplyStartDate', 'value' => '']) ?>
<?= $this->AspitFood->hidden('applyEndDate', ['id' => 'tmf212ApplyEndDate', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?php //画面遷移用*/ ?>
<?php //登録内容の確認用*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'toTmf210Form', 'type' => 'post',
                                        'url' => $this->Url->build(['controller' => 'tmf210', 'prefix' => 'food/master', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('shokuzaiId', ['id' => 'tmf210ShokuzaiId', 'value' => '']) ?>
<?= $this->AspitFood->hidden('shoriMode', ['id' => 'tmf210ShoriMode', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?php //オーダーブックマスタ（食材指定）用*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id'  => 'popupFormTmfa20', 'type' => 'post', 'target' => 'popupTmfa20',
                                        'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfa20/default.asp']); ?>
<?= $this->AspitFood->hidden('hidStartMode', ['id' => 'tmfa20StartMode', 'value' => '2']) ?>
<?= $this->AspitFood->hidden('hidOB_KigyoCd', ['id' => 'tmfa20OB_KigyoCd', 'value' => '']) ?>
<?= $this->AspitFood->hidden('hidOB_KSyokuzaiCd', ['id' => 'tmfa20OB_KShokuzaiCd', 'value' => '']) ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->hidden('workTodayDate', ['value' => date_create_immutable('today')->format(DateTimeUtility::DATE)]) ?>
<?= $this->AspitFood->hidden('workComCode', ['id' => 'workComCode', 'value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('hideCommandConfirmSetting', ['id' => 'hideCommandConfirmSetting', 'value' => $hideCommandConfirmSetting]) ?>
