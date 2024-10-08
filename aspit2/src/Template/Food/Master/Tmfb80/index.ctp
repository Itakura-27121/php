<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(臨時)」の検索条件画面のCTPファイル。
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
 * ・コントローラーで設定したView変数
 * @var bool          $isLogonHaisou
 * @var array         $searchFormData
 * @var array         $requestData
 * @var array         $haisouPatternList
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($requestData['backUrl']): ?>
    <li id="commandGotoBackUrl" class="text-button command-button">戻る</li>
<?php endif; ?>
<li id="commandGotoTmrc00" class="text-button command-button display-none">配送確認<br>カレンダ</li>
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
    <div class="flexbox-flex-end">
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                対象期間
            </td>
            <td>
                <?= $this->AspitFood->nengappi('targetDate', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate']); ?>
                を含む<?= h($searchFormData['calenderWeeks']) ?>週間
            </td>
        </tr>
        <?php if (!$isLogonHaisou): ?>
            <tr>
                <td class="criteria-cell-label">
                    配送部門名
                </td>
                <td>
                    <?= $this->AspitFood->select('haisouBumon', [], ['class' => 'width-full']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                地区名
            </td>
            <td>
                <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true, 'size' => 5]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idTenpoSearch">
                店舗名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => 5]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                配送パターン名
            </td>
            <td>
                <?= $this->AspitFood->select('haisouPattern', $haisouPatternList, ['class' => 'width-full']) ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_hacchuDate">
    <div class="flexbox-space-between">
        <div class="title-main">「発注日」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        設定毎の発注日を表示します。
    </div>
</div>
<div class="layer-description" id="description_shimeTime">
    <div class="flexbox-space-between">
        <div class="title-main">「発注締時間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        発注日の締時間を表示します。
    </div>
</div>
<div class="layer-description" id="description_leadTime">
    <div class="flexbox-space-between">
        <div class="title-main">「リードタイム」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        納品日の○日前を発注日とするかの期間を設定します。
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmrc00Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmrc00', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'backToPrePageForm', 'type' => 'post', 'url' => $requestData['backUrl']]); ?>
<?= $this->AspitFood->formEnd(); ?>


