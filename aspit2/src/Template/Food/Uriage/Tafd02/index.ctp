<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理　科目設定」の販売チャネル別利益管理　科目設定のCTPファイル。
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
 * @var array         $saleChannelKamokuHyo
 * @var array         $analysisReportOutputItems
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandGotoTafd00" class="text-button command-button display-none">検索<br>に戻る</li>
<li id="commandGotoTafd01" class="text-button command-button display-none">販売チャネル<br>設定</li>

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


<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 動作確認のためのダミーボタン用領域の開始 ▼▼▼*/ ?>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_gotoTafd00" value="gotoTafd00">
    <input type="button" id="dummy_gotoTafd01" value="gotoTafd01">

</div>
<?php $this->end(); /*▲▲▲ 動作確認のためのダミーボタン用領域の終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiSaleChannelKamokuHyo', 'type' => 'post']); ?>

<div id="criteriaGroupContent">
    <table id="saleChannelKamokuSettingTable" class="detail-table">
        <thead>
        <tr>
            <td class="col-saleChannel-kamoku-code">科目コード</td>
            <td class="col-saleChannel-kamoku-name">科目名称</td>
            <td class="col-analysis-report-output-item">分析帳票出力項目</td>
        </tr>
        </thead>
        <tbody>

        <?php foreach ($saleChannelKamokuHyo as $key => $row): ?>
            <tr>
                <td>
                    <span><?= h($row['科目CD']) ?></span>
                    <?= $this->AspitFood->hidden('saleChannelKamokuCode_' . $key, ['val' => $row['科目CD'], 'id' => 'saleChannelKamokuCode_' . $key]); ?>
                </td>
                <td>
                    <span><?= h($row['科目名称']) ?></span>
                    <?= $this->AspitFood->hidden('saleChannelKamokuCode_' . $key, ['val' => $row['科目名称'], 'id' => 'saleChannelKamokuCode_' . $key]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('analysisReportOutputItem_' . $key, $analysisReportOutputItems, ['val' => $row['出力項目区分'] . sprintf('%04d', $row['販売チャネルCD']), 'class' => 'select-analysis-report-output-item']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd00Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd00', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd01Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd01', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


