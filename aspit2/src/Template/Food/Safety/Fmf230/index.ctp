<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「取引先連絡先マスタ」の検索条件画面のCTPファイル。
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
 * @var int           $pageLimit
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandOpenWindowFmf231" class="text-button command-button display-none">新規登録</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->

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
    <?php /* TODO: 囲みが必要な場合は、<div class="criteria-group-header">抽出条件</div>のようなヘッダと<div class="criteria-group-content">を追加してください */ ?>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTorihikisakiSearch">
                    <label for="torihikisakiCode">仕入先名</label><?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <select name="torihikisakiCode" id="torihikisakiCode" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTorihikisakiSearch">
                    <label for="torihikisakiCode">メーカー名</label><?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('maker'); ?>
                </td>
                <td>
                    <select name="torihikisakiCode" id="torihikisakiCode" class="width-full">
                        <option>選択なし</option>
                    </select>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                    <span>
                        連絡先コード
                    </span>
            </td>
            <td>
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="contactCodeRangeArea">
                        <?= $this->AspitFood->text('contactCodeFrom', 4, ['class' => 'alphabet numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('contactCodeTo', 4, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="contactCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('contactCodeList', 5, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="contactCodeMethodArea">
                        <?= $this->AspitFood->radio('contactCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>担当者名</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('tantoshaName', 25, ['class' => 'search-layer-criteria-name']); ?>
                <?= $this->AspitFood->radio('tantoshaMethod', ['1' => '部分一致', '2' => '完全一致', '3' => '前方一致', '4' => '後方一致'], ['val' => '1']); ?>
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

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf231Form', 'type' => 'post', 'target' => 'windowFmf231', 'url' => $this->Url->build(['controller' => 'Fmf231', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="insertFlag" value="">
<input type="hidden" name="torihikisakiCode" value="">
<input type="hidden" name="contactCode" value="">
<input type="hidden" name="userType" value="<?= $this->getAspitSession()->workUserType(); ?>">
<?= $this->AspitFood->formEnd(); ?>


