<?php
//インポート
use App\Common\Enum\ExtJsLib;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「店舗メニューマスタ」の検索条件画面のCTPファイル。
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
 * @var int           $pageLimit
 * @var array         $menuBunruiList_1
 * @var array         $menuBunruiList_2
 * @var array         $searchFormData
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 25.4.18  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） リリース後修正 by 高柳
 */

//テーブルの縦横固定が必要なため、fixed_midashi.jsを利用
$this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<li id="commandShowInsert" class="text-button command-button">新規登録</li>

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
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
            <td class="criteria-cell-label">
                基準日
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->nengappi('baseDate', h($searchFormData['minYear']), h($searchFormData['maxYear']),
                    date_create()->format(DateTimeUtility::DATE), ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </td>
        </tr>
        <tr>
            <td id="tenpoLabel" class="criteria-cell-label link-text criteria-cell-label-search">
                店舗名
                <?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニュー分類1
            </td>
            <td>
                <?= $this->AspitFood->select('menuBunrui_1', $menuBunruiList_1, ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </td>
            <td class="criteria-cell-label">
                メニュー分類2
            </td>
            <td>
                <?= $this->AspitFood->select('menuBunrui_2', $menuBunruiList_2, ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニューコード
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="menuCodeRangeArea">
                        <?= $this->AspitFood->text('menuCodeFrom', 14, ['class' => 'alphabet']); ?>
                        ～
                        <?= $this->AspitFood->text('menuCodeTo', 14, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="menuCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('menuCodeList', 5, ['class' => 'alphabet', 'maxlength' => 70]); ?>
                    </div>
                    <div id="menuCodeMethodArea">
                        <?= $this->AspitFood->radio('menuCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                メニュー名称
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="menuNameRangeArea">
                        <?= $this->AspitFood->text('menuName', 50, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="protoCodeMethodArea">
                        <?= $this->AspitFood->radio('menuNameMethod', [1 => '全て含む', 2 => 'いずれかを含む'], ['val' => '1']); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                新メニュー名称
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="menuNameNewRangeArea">
                        <?= $this->AspitFood->text('menuNameNew', 50, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="protoCodeMethodArea">
                        <?= $this->AspitFood->radio('menuNameNewMethod', [1 => '全て含む', 2 => 'いずれかを含む'], ['val' => '1']); ?>
                    </div>
                </div>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmf571Form', 'type' => 'post', 'target' => 'windowTmf571', 'url' => $this->Url->build(['controller' => 'tmf571', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="mode">
<input type="hidden" name="menuCode">
<input type="hidden" name="gyotaiCode">
<input type="hidden" name="tenpoCode">
<input type="hidden" name="menuBumonOld">
<?= $this->AspitFood->formEnd(); ?>
