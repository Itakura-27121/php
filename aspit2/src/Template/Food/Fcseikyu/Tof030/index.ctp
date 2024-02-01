<?php
//インポート
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の検索条件画面のCTPファイル。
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
 * @var array         $nengetsu
 * @var int           $pageLimit
 * @var bool          $isExistTenpo
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @version  Rev 24.1.26  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 横尾
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandKickExeTop030" class="text-button command-button command-important display-none">実行</li>
<li id="commandUpdateToConfirmed" class="text-button command-button command-important display-none">確定</li>
<li id="commandUpdateForCancelOfConfirmed" class="text-button command-button command-important display-none">確定解除</li>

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
        </tr>
        <tr>
            <td class="criteria-cell-label">
                請求年月
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->nengetsu('nengetsu', $nengetsu['minYear'], $nengetsu['maxYear'], $nengetsu['default']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idKigyoSearch">
                FCジー企業<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->select('kigyo', [], ['multiple' => true, 'size' => 5, 'class' => 'width-full']); ?>
            </td>
        </tr>
        <?php if ($isExistTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('tenpo', [], ['multiple' => true, 'size' => 5, 'class' => 'width-full']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                抽出対象
            </td>
            <td class="cell-criteria-field">
                <label for="never"><?= $this->AspitFood->checkbox('never', ['id' => 'never', 'checked' => true]);
                    ?>未実行</label>
                <label for="notConfirmed"><?= $this->AspitFood->checkbox('notConfirmed', ['id' => 'notConfirmed', 'checked' => true]);
                    ?>未確定</label>
                <label for="confirmed"><?= $this->AspitFood->checkbox('confirmed', ['id' => 'confirmed', 'checked' => true]);
                    ?>確定済み</label>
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
