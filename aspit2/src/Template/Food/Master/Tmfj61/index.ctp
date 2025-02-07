<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「変換表設定」の変換表設定画面のCTPファイル。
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
 * @var array         $settingList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandGotoTmfj60" class="text-button command-button display-none">パターン<br>設定</li>
<li id="commandGotoTmfj61" class="text-button command-button display-none">変換表<br>設定</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandInsertTable" class="text-button command-button command-important display-none">新規追加</li>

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

<?php /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'convertListForm', 'type' => 'post']); ?>
    <div id="viewConvertList">
        <div class="criteria-none-tab">
            <table id="criteriaTable" class="detail-table">
                <thead>
                <tr>
                    <td>変換区分</td>
                    <td>変換区分名</td>
                    <td>明細設定</td>
                    <td>削除</td>
                </tr>
                </thead>
                <tbody>
                <?php //foreach ($convertList as $key => $row): ?>
                <tr>
                    <td>
                        <span>変換区分</span>
                        <?= $this->AspitFood->hidden('convertKubun', ['class' => 'convert-info', 'val' => '変換区分']); ?>
                    </td>
                    <td>
                        <span>変換区分名</span>
                        <?= $this->AspitFood->hidden('convertKubunName', ['class' => 'convert-info', 'val' => '変換区分名']); ?>
                    </td>
                    <td>
                                <span class="link-text convertDetailConfig">
                                    明細設定(4件)
                                </span>
                    </td>
                    <td>
                        <div class="reset-criteria-button text-button delete-button delete-convert-kubun">
                            削除
                        </div>
                    </td>
                </tr>
                <?php //endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>
<?php /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 動作確認のためのダミーボタン用領域の開始 ▼▼▼*/ ?>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_loadLayerConversionSetting" value="loadLayerConversionSetting">
    <input type="button" id="dummy_gotoTmfj60" value="gotoTmfj60">
    <input type="button" id="dummy_gotoTmfj61" value="gotoTmfj61">

</div>
<?php /*▲▲▲ 動作確認のためのダミーボタン用領域の終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfj60Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfj60', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfj61Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfj61', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


