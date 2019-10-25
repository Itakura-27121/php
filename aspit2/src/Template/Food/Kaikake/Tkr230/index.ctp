<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「請求書・支払通知書発行」の検索条件画面のCTPファイル。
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
 * @var array         $searchFormData
 * @var array         $chikuList
 * @var array         $shiiresakiList
 * @version Rev 19.6.3   No19_006  No.19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) 新規作成 by 村井
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button">帳票設定</li>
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
                出力帳票
            </td>
            <td>
                <?= $this->AspitFood->radio('reportType',
                    ['0' => '請求書（事業部向け）', '1' => '請求書（仕入先向け）', '2' => '支払通知書（仕入先向け）'], ['val' => '0']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                対象月度
            </td>
            <td>
                <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], date_create('-1 month')->format('Y/m'), ['getsudo' => true]); ?>
            </td>
        </tr>
        <tr id="tenpoRow">
            <td class="criteria-cell-label">
                事業部名
            </td>
            <td>
                <?= $this->AspitFood->select('chiku', $chikuList, ['class' => 'width-full', 'multiple' => true, 'value' => '0', 'size' => '5']); ?>
                <?= $this->AspitFood->hidden('chikuFirstSelected', ['val' => '', 'id' => 'chikuFirstSelected']); ?>
            </td>
        </tr>
        <tr id="shiiresakiSeikyuMotoRow" class="display-none">
            <td class="criteria-cell-label-search" id="idShiiresakiSearch_seikyuMoto">
                仕入先名<?= $this->AspitFood->loupeIcon(); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('shiiresaki_seikyuMoto', $shiiresakiList['請求書'], ['class' => 'width-full', 'multiple' => true, 'value' => '0', 'size' => '5']); ?>
                <?= $this->AspitFood->hidden('shiiresakiSeikyuMotoFirstSelected', ['val' => '', 'id' => 'shiiresakiSeikyuMotoFirstSelected']); ?>
            </td>
        </tr>
        <tr id="shiiresakiPaymentSakiRow" class="display-none">
            <td class="criteria-cell-label-search" id="idShiiresakiSearch_paymentSaki">
                仕入先名<?= $this->AspitFood->loupeIcon(); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('shiiresaki_paymentSaki', $shiiresakiList['支払通知書'], ['class' => 'width-full', 'multiple' => true, 'value' => '0', 'size' => '5']); ?>
                <?= $this->AspitFood->hidden('shiiresakiPaymentSakiFirstSelected', ['val' => '', 'id' => 'shiiresakiPaymentSakiFirstSelected']); ?>
            </td>
        </tr>
        <tr id="meisaiOutputRow" class="display-none">
            <td class="criteria-cell-label">
                科目単位の明細出力
            </td>
            <td>
                <label>
                    <?= $this->AspitFood->checkbox('isMeisaiOutput', ['class' => '']); ?>出力する
                </label>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
