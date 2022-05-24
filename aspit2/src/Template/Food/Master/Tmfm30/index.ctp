<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\View\AspitFoodView;

/**
 * 「原価分析設定マスタ」の検索条件画面のCTPファイル。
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
 * @var mixed[]       $searchFormData
 * @var mixed[]       $pagingData
 * @var mixed[]       $targetList
 * @var mixed[]       $targetShiiresakiList
 * @version Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandOpenWindowTmfm21" class="text-button command-button display-none">新規登録</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->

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
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            表示件数
        </td>
        <td>

        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label-search" id="idTargetLabel">
            <label for="kigyoCode">企業名<?= $this->AspitFood->loupeIcon(); ?></label>
            <input type="hidden" name="kigyoOrShiiresakiRowName" id="idKigyoOrShiiresakiRowName" value="企業名">

        </td>
        <td>
            <?= $this->AspitFood->select('targetKigyoCode', $targetList, ['id' => 'idTargetSelectBox']) ?>
            <input type="hidden" name="targetKigyoName" id="idTargetKigyoName" value="">
        </td>
    </tr>

    <tr>
        <td class="criteria-cell-label-search" id="idKigyoSearch">
            <label>仕入先</label>
            <?php $this->addSearchLayerList('shiiresaki'); ?>
        </td>
        <td>
            <?= $this->AspitFood->select('', $targetShiiresakiList, ['id' => 'shiiresaki', 'multiple' => true]) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            設定
        </td>
        <td>
            <?= $this->AspitFood->radio('settei', ['0' => '設定済み', '1' => '未設定', '2' => '全て']); ?>
        </td>
    </tr>
</table>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->hidden('showMeisaiFlag', ['val' => false]); ?>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTmfm21Form', 'type' => 'post', 'target' => 'windowTmfm21', 'url' => $this->Url->build(['controller' => 'Tmfm21', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<input type="hidden" name="groupCode" value="0">
<?= $this->AspitFood->formEnd(); ?>
