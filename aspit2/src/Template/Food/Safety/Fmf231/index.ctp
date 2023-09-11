<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「取引先連絡先登録/更新」のポップアップ画面のCTPファイル。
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
 * @var array         $contactData
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($settingList['insertFlag'] === "1"): ?>
    <li id="commandInsertRecords" class="text-button command-button command-important">登録</li>
<?php else: ?>
    <li id="commandDeleteRecords" class="text-button command-button command-important">削除</li>
    <li id="commandUpdateRecords" class="text-button command-button command-important">更新</li>
<?php endif; ?>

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
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr data-role="<?= $this->getAspitSession()->workUserType() === UserType::HONBU ? 'shiiresaki' : 'maker' ?>">
            <td class="criteria-cell-label-search" id="idTorihikisakiSearch">
                <label for="torihikisakiCode"><?= $this->getAspitSession()->workUserType() === UserType::HONBU ? '仕入先名' : 'メーカー名' ?></label>
                <?php if ($settingList['insertFlag'] === "1"): ?>
                    <?= $this->AspitFood->loupeIcon(); ?>
                <?php endif; ?>
                <?php $this->addSearchLayerList($this->getAspitSession()->workUserType() === UserType::HONBU ? 'shiiresaki' : 'maker'); ?>
            </td>
            <td>
                <?php if ($settingList['insertFlag'] === "1"): ?>
                    <?= $this->AspitFood->select('torihikisakiCode', [], ['class' => 'width-full', 'multiple' => false]) ?>
                <?php else: ?>
                    <?= $contactData['取引先名称']; ?>
                    <?= $this->AspitFood->hidden('torihikisakiCode', ['val' => $contactData['取引先CD']]) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>連絡先コード</span>
            </td>
            <td colspan="3">
                <?php if ($settingList['insertFlag'] === "1"): ?>
                    <?= $this->AspitFood->text('contactCode', 4, ['class' => 'numeric-4', 'val' => '']); ?>
                <?php else: ?>
                    <?= $contactData['連絡先CD']; ?>
                    <?= $this->AspitFood->hidden('contactCode', ['val' => $contactData['連絡先CD']]) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>担当者名</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('tantoshaName', 25, ['class' => 'search-layer-criteria-name', 'val' => $contactData['担当者名']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>所在地郵便番号</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('postalCode', 8, ['class' => 'search-layer-criteria-name', 'val' => $contactData['所在地郵便番号']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>所在地</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->text('location', 25, ['class' => 'search-layer-criteria-name', 'val' => $contactData['所在地']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>電話番号</span>
            </td>
            <td>
                <?= $this->AspitFood->text('phoneNumber', 13, ['class' => 'search-layer-criteria-name', 'val' => $contactData['電話番号']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>担当者メールアドレス</span>
            </td>
            <td>
                <?= $this->AspitFood->text('mailAddress', 50, ['class' => 'search-layer-criteria-name', 'val' => $contactData['担当者メールアドレス']]); ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>



