<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「棚卸データアップロード」の検索条件画面のCTPファイル。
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
 * @var array         $accept
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">履歴<br>レイヤ</li>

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

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>ファイル１（メイン）</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('isOverwrite', [1 => '上書き', 0 => '合算']) ?>
            </td>
        </tr>
    </table>
    <div>↓アップロードしたいファイルをここにドロップ、または参照ボタンからファイルを追加してください。</div>
    <table class="criteria-table">
        <tr>
            <td>
                <div id="tanaoroshiDataUploadContainer" class="tanaoroshi-data-upload-image-container"><img
                            id="tanaoroshiDataUploadImage" src="" alt="" title=""/></div>
            </td>
        </tr>
        <tr>
            <td>
                <?= $this->AspitFood->fileSelectButton("tanaoroshiDataUploadSelect") ?>
                <?= $this->AspitFood->fileCancelButton("tanaoroshiDataUploadCancel") ?>
                <label id="tanaoroshiDataUploadName" class="file-name-label">選択されていません</label>
                <?= $this->AspitFood->file("tanaoroshiDataUpload", ["class" => "upload-file-select display-none", "accept" => $accept]) ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 動作確認のためのダミーボタン用領域の開始 ▼▼▼*/ ?>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_loadHistoryLayer" value="loadHistoryLayer">

</div>
<?php $this->end(); /*▲▲▲ 動作確認のためのダミーボタン用領域の終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>


<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

