<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細あり)」のアップロードフォームによるアップロード<iframe>内のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *  ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $program_css
 *  ・コントローラーで設定したView変数
 * @var string        $fcmode
 * @var string        $resultMessage
 * @var bool          $paidHolidayFlg
 * @version Rev 24.3.8 V2A9-276 有休管理新機能の追加（s-1106）新規作成 by 吉田
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード<iframe>が複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
$formUrl = $this->Url->build(['action' => 'uploadFile', '_base' => false]);
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・電話番号検出無効
 * ・CSS設定
 *   ・全画面共通CSS
 *   ・業務画面共通CSS
 *   ・業務カテゴリCSS
 *   ・画面固有CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title></title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css($aspit_food_css) . PHP_EOL ?>
    <?= $this->Html->css($category_css) . PHP_EOL ?>
    <?= $this->Html->css($program_css) . PHP_EOL ?>
</head>
<body id="iframeUploadBody">

<?php if ($resultMessage): ?>
    <div class="flexbox-center message-container">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
<?php endif; ?>
<?php /*▼▼▼ ファイルアップロード用のフォーム ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'uploadForm', 'type' => 'file', 'target' => 'iframeUpload', 'url' => $this->Url->build(['action' => 'uploadFile', '_base' => false])]); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="detailTable_uploadForm" class="criteria-table">
        <tr>
            <?php if ($paidHolidayFlg == 0): ?>
                <td class="criteria-cell-label">データ種別</td>
                <td>
                    <?= $this->AspitFood->radio('dataType', ['1' => '従業員マスタ', '2' => '有休情報'], ['val' => '1']) ?>
                </td>
            <?php endif; ?>
        </tr>
        <tr>
            <td class="criteria-cell-label">送信ファイル</td>
            <td>
                <?= $this->AspitFood->fileSelectButton("fileSelectButton") ?>
                <?= $this->AspitFood->fileCancelButton("fileCancelButton") ?>
                <span id="fileNameLabel" class="file-name-label">選択されていません</span>
                <?= $this->Form->file("uploadFile", ["id" => "uploadFile", "class" => "width-full upload-file-select display-none", "accept" => ".csv"]) ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($fcmode)]); ?>

<div class="flexbox-center">
    <div id="actionUploadFile" class="request-action-button text-button">
        送信
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="uploadMode" value="uploadForm">

</body>
</html>
