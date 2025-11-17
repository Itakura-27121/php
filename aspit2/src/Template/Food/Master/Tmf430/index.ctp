<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode as ShoriMode;
use App\Common\Item\Food\Master\ShoriPhase;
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
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var mixed[]       $masterSettingData
 * @var ShoriPhase    $shoriPhase
 * @var bool          $isUsed2Price
 * @var bool          $isUsed3Price
 * @var bool          $hanseihinOnlyFlag
 * @var string        $fmf020Url
 * @var string        $fmf025Url
 * @var string        $tmfa20Url
 * @var string        $tmf910Url
 * @var string        $tmfk00Url
 * @var string        $tmfk20Url
 * @var bool          $isSVR
 * @var string        $kigyoList
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 23.4.24  V2A9-98    食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 25.8.18  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 * @version  Rev 25.11.5  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */

//ｶﾅ自動入力
$this->addExtJsLib(ExtJsLib::AUTO_KANA);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandInsertShokuzai" class="text-button command-button display-none"><?= lfToBr("仕入先\n企業食材\n登録") ?></li>
<?php if ($this->isPc()): ?>
    <li id="commandCheckHistory" class="text-button command-button display-none"><?= lfToBr("食材変更\n履歴表示") ?></li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$isSVR): ?>
    <li id="commandConfirmSetting" class="text-button command-button display-none"><?= lfToBr("設定状況\n確認") ?></li>
    <li id="commandHandlingSetting"
        class="text-button command-button display-none"><?= lfToBr("食材使用可否\n取扱終了設定") ?></li>
    <li id="commandShiiresaki" class="text-button command-button display-none"><?= lfToBr("食材仕入先\n設定") ?></li>
    <?php if ($this->isPc()): ?>
        <li id="commandRegister" class="text-button command-button display-none"><?= lfToBr("商品情報\n登録") ?></li>
        <li id="commandShowItemInfo" class="text-button command-button display-none"><?= lfToBr("商品情報\n表示") ?></li>
    <?php endif; ?>
<?php endif; ?>
<li id="commandNext" class="text-button command-button command-important display-none">次へ</li>
<li id="commandConfirmCancelDelete" class="text-button command-button display-none"><?= lfToBr("削除予定\n解除確認") ?></li>
<li id="commandConfirmDelete" class="text-button command-button display-none">削除確認</li>
<li id="commandConfirmInput"
    class="text-button command-button command-important display-none"><?= lfToBr("入力内容の\n確認") ?></li>
<li id="commandConfirmShonin" class="text-button command-button command-important display-none">承認</li>
<li id="commandConfirmFirstShonin" class="text-button command-button command-important display-none">一次承認</li>
<li id="commandConfirmFinalShonin" class="text-button command-button command-important display-none">最終承認</li>
<li id="commandConfirmRemand" class="text-button command-button display-none">差し戻し</li>
<li id="commandConfirmReject" class="text-button command-button display-none">却下</li>

<li id="commandRevision" class="text-button command-button display-none"><?= lfToBr("入力内容の\n修正") ?></li>
<li id="commandPrev" class="text-button command-button display-none">戻る</li>
<li id="commandInsert" class="text-button command-button command-important display-none">登録</li>
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<li id="commandDelete" class="text-button command-button display-none">削除</li>
<li id="commandShonin" class="text-button command-button command-important display-none">承認</li>
<li id="commandFirstShonin" class="text-button command-button command-important display-none">一次承認</li>
<li id="commandFinalShonin" class="text-button command-button command-important display-none">最終承認</li>
<li id="commandReject" class="text-button command-button display-none">却下</li>
<li id="commandRemand" class="text-button command-button display-none">差し戻し</li>
<li id="commandCancelDelete" class="text-button command-button display-none"><?= lfToBr("削除予定\n解除") ?></li>

<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-flex-start">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<div id="shokuzai_register_steps" class="display-none flexbox-center shokuzai-steps">
        <span id="registerStepsInput"
              class="setting-step <?= h($shoriPhase->isInput() ? 'setting-step-current' : '') ?>">（１）食材情報の<?= h($requestData['hidShoriMode'] === ShoriMode::SHONIN ? '確認・修正' : '入力') ?></span>
    <span class="setting-step-arrow <?= $this->isTablet() ? 'setting-step-arrow-tablet' : '' ?>"></span>
    <span id="registerStepsConfirm"
          class="setting-step <?= h($shoriPhase->isConfirm() ? 'setting-step-current' : '') ?>">（２）入力内容の確認</span>
    <span class="setting-step-arrow <?= $this->isTablet() ? 'setting-step-arrow-tablet' : '' ?>"></span>
    <span id="registerStepsComplete"
          class="setting-step">（３）登録完了</span>
</div>
<div id="shokuzai_delete_steps" class="display-none flexbox-center shokuzai-steps">
        <span id="deleteStepsConfirm"
              class="setting-step <?= h($shoriPhase->isInput() ? 'setting-step-current' : '') ?>">（１）食材情報の確認</span>
    <span class="setting-step-arrow <?= $this->isTablet() ? 'setting-step-arrow-tablet' : '' ?>"></span>
    <span id="deleteStepsComplete"
          class="setting-step">（２）削除完了</span>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<?= $this->AspitFood->hidden('workTodayDate', ['value' => date_create_immutable('today')->format(DateTimeUtility::DATE)]) ?>
<?= $this->AspitFood->hidden('isUsed2Price', ['value' => $isUsed2Price ? '1' : '0']) ?>
<?= $this->AspitFood->hidden('isUsed3Price', ['value' => $isUsed3Price ? '1' : '0']) ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'tmf430Form', 'type' => 'post', 'target' => 'Tmf430_Sub', 'url' => ['action' => 'index']]) ?>
<?= $this->AspitFood->hidden('hidShiiresakiCode_ShiiresakiShokuzai', ['value' => '']) ?>
<?= $this->AspitFood->hidden('kigyoShokuzaiCode_ShiiresakiShokuzai', ['value' => '']) ?>
<?= $this->AspitFood->hidden('hidShokuzaiId_ShiiresakiShokuzai', ['value' => '']) ?>
<?= $this->AspitFood->hidden('gyoshaShokuzaiName_ShiiresakiShokuzai', ['value' => '']) ?>
<?= $this->AspitFood->hidden('gyoshaShokuzaiKana_ShiiresakiShokuzai', ['value' => '']) ?>
<?= $this->AspitFood->hidden('hidFcmode', ['name' => 'fcmode', 'value' => $fcmode]) ?>
<?php if ($isSVR): ?>
    <?= $this->AspitFood->hidden('hidKigyoCode_ShiiresakiShokuzai', ['value' => '']) ?>
    <?= $this->AspitFood->hidden('kigyoName_ShiiresakiShokuzai', ['value' => '']) ?>
<?php endif; ?>
<?= $this->AspitFood->formEnd() ?>

<?= $this->AspitFood->formCreate(NULL, ['id'  => 'tmf431Form', 'type' => 'post', 'target' => 'Tmf431',
                                        'url' => $this->Url->build(['controller' => 'tmf431' . DS, 'action' => 'index', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('tmf431FormHanseihinKubun', ['name' => 'hanseihinKubun', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmf431FormShokuzaiId', ['name' => 'shokuzaiId', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmf431FormKigyoCode', ['name' => 'kigyoCode', 'value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('tmf431FormKigyoShokuzaiCode', ['name' => 'kigyoShokuzaiCode', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmf431FormFcmode', ['name' => 'fcmode', 'value' => $fcmode]) ?>
<?= $this->AspitFood->formEnd() ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'tmfa20Form', 'type' => 'post', 'target' => 'Tmfa20', 'url' => $tmfa20Url]) ?>
<?= $this->AspitFood->hidden('tmfa20FormStartMode', ['name' => 'hidStartMode', 'value' => '2']) ?>
<?= $this->AspitFood->hidden('tmfa20FormOB_KigyoCode', ['name' => 'hidOB_KigyoCd', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmfa20FormOB_KigyoShokuzaiCode', ['name' => 'hidOB_KSyokuzaiCd', 'value' => '']) ?>
<?= $this->AspitFood->formEnd() ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'tmf910Form', 'type' => 'post', 'target' => 'Tmf910', 'url' => $tmf910Url]) ?>
<?= $this->AspitFood->hidden('tmf910FormStartMode', ['name' => 'hidStartMode', 'value' => '2']) ?>
<?= $this->AspitFood->hidden('tmf910FormKigyoCode', ['name' => 'hidKigyoCD', 'value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('tmf910FormKigyoShokuzaiCode', ['name' => 'hidSyokuzaiCD', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmf910FormShokuzaiId', ['name' => 'hidSyokuzaiID', 'value' => '']) ?>
<?= $this->AspitFood->formEnd() ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'tmfk00Form', 'type' => 'post', 'target' => 'Tmfk00', 'url' => $tmfk00Url]) ?>
<?= $this->AspitFood->hidden('tmfk00FormKigyoShokuzaiCode', ['name' => 'hidKigyoShokuzaiCd', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmfk00FormOrderByKubun', ['name' => 'hidOrderByKubun', 'value' => '0']) ?>
<?= $this->AspitFood->hidden('tmfk00FormTenpoCode', ['name' => 'hidTenpoCd', 'value' => '0']) ?>
<?= $this->AspitFood->hidden('tmfk00FormKigyoCode', ['name' => 'hidKigyoCd', 'value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('tmfk00FormStartMode', ['name' => 'hidStartMode', 'value' => '2']) ?>
<?= $this->AspitFood->hidden('tmfk00FormPopupMotoId', ['name' => 'hidPopupMotoId', 'value' => 'TMF430']) ?>
<?= $this->AspitFood->hidden('tmfk00FormSearchBaseKubun', ['name' => 'hidKensakuKijunKubun', 'value' => '1']) ?>
<?= $this->AspitFood->hidden('tmfk00FormSearchExecuteFlag', ['name' => 'hidSearchExecuteFlg', 'value' => '1']) ?>
<?= $this->AspitFood->formEnd() ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'tmfk20Form', 'type' => 'post', 'target' => 'Tmfk20', 'url' => $tmfk20Url]) ?>
<?= $this->AspitFood->hidden('tmfk20FormKigyoCode', ['name' => 'hidKigyoCd', 'value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('tmfk20FormKigyoShokuzaiCode', ['name' => 'hidKigyoShokuzaiCd', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmfk20FormShiiresakiCode', ['name' => 'hidShiiresakiCd', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmfk20FormGyoshaShokuzaiCode', ['name' => 'hidGyoshaShokuzaiCd', 'value' => '']) ?>
<?= $this->AspitFood->hidden('tmfk20FormSearchBaseKubun', ['name' => 'hidKensakuKijunKubun', 'value' => '1']) ?>
<?= $this->AspitFood->hidden('tmfk20FormStartMode', ['name' => 'hidStartMode', 'value' => '2']) ?>
<?= $this->AspitFood->hidden('tmfk20FormPopupMotoId', ['name' => 'hidPopupMotoId', 'value' => 'TMF430']) ?>
<?= $this->AspitFood->hidden('tmfk20FormSearchExecuteFlag', ['name' => 'hidSearchExecuteFlg', 'value' => '1']) ?>
<?= $this->AspitFood->formEnd() ?>

<?php /* 「商品情報登録」「商品情報表示」コマンドで使用 */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'fmf020Form', 'type' => 'post', 'target' => 'Fmf020', 'url' => $this->Url->build(['controller' => 'fmf020', 'prefix' => 'food/safety', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="mode">
<input type="hidden" name="kigyoCode">
<input type="hidden" name="gyoshaCode">
<input type="hidden" name="shiiresakiCode">
<input type="hidden" name="shiiresakiShokuzaiCode">
<input type="hidden" name="makerCode">
<input type="hidden" name="makerPrivateCode">
<input type="hidden" name="commonShohinCode">
<input type="hidden" name="itfCode">
<input type="hidden" name="hideQualityFlg">
<input type="hidden" name="hidePriceFlg">
<?= $this->AspitFood->formEnd(); ?>

<?php /* 登録状況確認レイヤの追加 */ ?>
<?php $this->addModuleJsList('Master', 'KigyoShokuzaiExistsCheck'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_LAYER', 'Master', 'KigyoShokuzaiExistsCheck', 'loadLayer'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_MEISAI', 'Master', 'KigyoShokuzaiExistsCheck', 'loadMeisai'); ?>

<?php /* ファイルアップロードレイヤの追加 */ ?>
<?php $this->addModuleJsList('Master', 'ShokuzaiFileUpload'); ?>
<?php $this->addModuleJsUrl('URL_SHOKUZAI_FILE_UPLOAD_LOAD_LAYER', 'Master', 'ShokuzaiFileUpload', 'loadLayer'); ?>

<div id="messageContainer" class="display-none">
    <div id="multiGyoshaKigyoShokuzaiCautionArea" class="display-none">
        <div id="multiGyoshaKigyoShokuzaiCautionMessage" class="flexbox-center">
            <span class="notice-message">
                企業食材コードは既に登録済みです。
            </span>
        </div>
        <div class="flexbox-center">
            <div>
                <div id="multiGyoshaKigyoShokuzaiCaution"></div>
                <div>
                    このまま承認処理を行う場合は<span class="text-red">「承認」</span>ボタンを、
                    企業食材コードを変更する場合は<span class="text-red">「入力内容の修正」</span>ボタンを押下してください。
                </div>
                <div>※このまま承認を行った場合、食材仕入先設定が必要となります。</div>
            </div>
        </div>
    </div>
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="autoNumberErrorMessageContainer" class="display-none">
    <div class="flexbox-center text-red">
        <span id="autoNumberErrorMessageText"></span>
    </div>
</div>
<div id="errorDeliveryPatternTableContainer" class="display-none flexbox-center">
    <table id="errorDeliveryPatternTable">
        <tr id="errorDeliveryPatternTableHeader">
            <td class="criteria-cell-label table-cell-center">店舗CD</td>
            <td class="criteria-cell-label table-cell-center">納品日</td>
            <td class="criteria-cell-label table-cell-center">配送パターンCD</td>
            <td class="criteria-cell-label table-cell-center">配送パターン名</td>
        </tr>
        <tr id="dummyDeliveryPattern" class="display-none">
            <td class="cell-criteria-field table-cell-right"><?php /* tenpoCode */ ?></td>
            <td class="cell-criteria-field table-cell-center"><?php /* nouhinDate */ ?></td>
            <td class="cell-criteria-field table-cell-right"><?php /* deliveryPatternCode */ ?></td>
            <td class="cell-criteria-field table-cell-left"><?php /* deliveryPatternName */ ?></td>
        </tr>
    </table>
</div>

<div id="completePhaseTextButtonArea" class="display-none">
    <?php if ($isSVR): ?>
        <div class="flexbox-center">
            <div id="actionConfirmRegister" class="text-button shokuzai-action-button shokuzai-input-button">
                登録内容の確認
            </div>
        </div>
    <?php else: ?>
        <div class="flexbox-center">
            <div id="actionConfirmRegister" class="text-button shokuzai-action-button shokuzai-input-button">
                登録内容の確認
            </div>
            <div id="actionSettingHandlingTarget"
                 class="text-button shokuzai-action-button shokuzai-input-button">食材使用可否・取扱終了設定
            </div>
        </div>
        <div class="flexbox-center">
            <div id="actionOrderBookMaster" class="text-button shokuzai-action-button shokuzai-input-button">
                オーダーブックマスタ(食材指定)へ
            </div>
            <div id="actionSettingShokuzaiShiiresaki"
                 class="text-button shokuzai-action-button shokuzai-input-button">食材仕入先設定
            </div>
        </div>
    <?php endif; ?>
</div>

<div id="shokuzaiInformationContainer">
</div>

<?php /* 検索レイヤJSはあらかじめ指定しておく */ ?>
<?php $this->addSearchLayerList('shiiresaki'); ?>
<?php $this->addSearchLayerList('daibunrui'); ?>
<?php $this->addSearchLayerList('chubunrui'); ?>
<?php $this->addSearchLayerList('deliveryPattern'); ?>
<?php $this->addSearchLayerList('deliveryBumon'); ?>
<?php $this->addSearchLayerList('unit'); ?>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'requestForm', 'type' => 'post']); ?>
<?php foreach ($requestData as $name => $value): ?>
    <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?= $this->AspitFood->hidden('hanseihinOnlyFlag', ['value' => $hanseihinOnlyFlag ? '1' : '0']) ?>
<?= $this->AspitFood->hidden('selectedKigyoCode', ['id' => 'selectedKigyoCode', 'value' => $requestData['hidKigyoCd']]) ?>
<?= $this->AspitFood->hidden('selectedKigyoName', ['id' => 'selectedKigyoName', 'value' => $requestData['kigyoName']]) ?>
<?= $this->AspitFood->formEnd(); ?>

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
<div id="layerInformationBackground" class="layer-background display-none" style="height: 762px;"></div>

<?php if ($isSVR && !empty($kigyoList)): ?>
    <div id="selectKigyoCodeContainer">
        <P>企業を選択してください</P>
        <table id="detailTable_selectKigyoCode" class="detail-table">
            <thead>
            <tr>
                <td class="code">コード</td>
                <td class="name">名称</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($kigyoList as $kigyo): ?>
                <tr>
                    <td class="code">
                        <span class="link-text" data-code="<?= h($kigyo['企業CD']) ?>"
                              data-name="<?= h($kigyo['企業略称']) ?>"><?= h($kigyo['企業CD']) ?></span>
                    </td>
                    <td class="name">
                        <span class="link-text" data-code="<?= h($kigyo['企業CD']) ?>"
                              data-name="<?= h($kigyo['企業略称']) ?>"><?= h($kigyo['企業略称']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
