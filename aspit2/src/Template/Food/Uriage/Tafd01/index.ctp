<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理　販売チャネル設定」の販売チャネル別利益管理　販売チャネル設定のCTPファイル。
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
 * @var array         $saleChannelHyo
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandGotoTafd00" class="text-button command-button display-none">検索<br>に戻る</li>
<li id="commandGotoTafd02" class="text-button command-button display-none">科目<br>設定</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiSaleChannelHyo', 'type' => 'post']); ?>

<div id="criteriaGroupContent">
    <table id="saleChannelSettingTable" class="detail-table">
        <thead>
        <tr>
            <td class="col-saleChannel-code">販売チャネルコード</td>
            <td class="col-saleChannel-name">販売チャネル名</td>
            <td class="col-provisional-sales-commission-rate">暫定販売手数料率</td>
            <td class="col-delete-checkbox">削除</td>
        </tr>
        </thead>
        <tbody>
        <?php if (count($saleChannelHyo) == 0): ?>
            <tr>
                <td>
                    <?= $this->AspitFood->text('addSaleChannelCode_0', 4, ['id' => 'addSaleChannelCode_0', 'class' => 'sub-saleChannelCode text-saleChannelHyo .text-sale-channel-code']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('addSaleChannelName_0', 10, ['id' => 'addSaleChannelName_0', 'class' => 'sub-saleChannelName text-saleChannelHyo']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text(' addProvisionalSalesCommissionRate_0', 6, ['id' => 'addProvisionalSalesCommissionRate_0', 'class' => 'sub-provisionalSalesCommissionRate text-saleChannelHyo text-provisional-sales-commission-rate', 'val' => '0.00']); ?>
                </td>
                <td class="delete-checkbox">
                    <?= $this->Form->checkbox('addDeleteCheckbox_0', ['class' => 'sub-deleteCheckbox', 'checked' => false]); ?>
                </td>
            </tr>
        <?php else: ?>

            <?php foreach ($saleChannelHyo as $key => $row): ?>
                <tr>
                    <td>
                        <span><?= h($row['販売チャネルCD']) ?></span>
                        <?= $this->AspitFood->hidden('saleChannelCode_' . $key, ['val' => $row['販売チャネルCD'], 'id' => 'saleChannelCode_' . $key]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('saleChannelName_' . $key, 10, ['id' => 'saleChannelName_' . $key, 'class' => 'text-saleChannelHyo', 'val' => $row['販売チャネル名称']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('provisionalSalesCommissionRate_' . $key, 6, ['id' => 'provisionalSalesCommissionRate_' . $key, 'class' => 'text-saleChannelHyo text-provisional-sales-commission-rate', 'val' => $row['暫定販売手数料率'] == NULL ? '0.00' : $row['暫定販売手数料率']]); ?>
                    </td>
                    <td class="delete-checkbox">
                        <?= $this->Form->checkbox('deleteCheckbox_' . $key, ['checked' => false]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->AspitFood->hidden('selectCount', ['val' => count($saleChannelHyo)]); ?>
<?= $this->AspitFood->hidden('addRowCount', ['val' => '0']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php /*行追加処理でclone()元になる空テーブル*/ ?>
<table id="saleChannelSettingSubTable" class="display-none">
    <tbody>
    <tr>
        <td>
            <?= $this->AspitFood->text('', 4, ['class' => 'sub-saleChannelCode text-saleChannelHyo text-sale-channel-code']); ?>
        </td>
        <td>
            <?= $this->AspitFood->text('', 10, ['class' => 'sub-saleChannelName text-saleChannelHyo']); ?>
        </td>
        <td>
            <?= $this->AspitFood->text('', 6, ['class' => 'sub-provisionalSalesCommissionRate text-saleChannelHyo text-provisional-sales-commission-rate']); ?>
        </td>
        <td><?= $this->Form->checkbox('', ['class' => 'sub-deleteCheckbox', 'checked' => false]); ?></td>
    </tr>
    </tbody>
</table>

<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="commandAddRow" class="request-action-button text-button">
        行追加
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>

<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>


<?php $this->start('requestAdditionContents'); /*▼▼▼ 動作確認のためのダミーボタン用領域の開始 ▼▼▼*/ ?>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_gotoTafd00" value="gotoTafd00">
    <input type="button" id="dummy_gotoTafd02" value="gotoTafd02">

</div>
<?php $this->end(); /*▲▲▲ 動作確認のためのダミーボタン用領域の終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd00Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd00', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd02Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd02', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


