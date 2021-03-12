<?php
//インポート
use App\Controller\Food\Zaiko\Tgf530Controller;
use App\View\AspitFoodView;

/**
 * 「棚卸データアップロード」のアップロードフォームによるアップロード<iframe>内のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $program_css
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */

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
    <?php /*▼▼▼ アップロード<iframe>内なので特別に直接記述 ▼▼▼*/ ?>
    <style>
        html {
            overflow-y: hidden;
        }
    </style>
</head>
<body id="iframeUploadBody">

<?php /*▼▼▼ ファイルアップロード用のフォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'uploadForm', 'type' => 'file', 'target' => 'iframeUpload', 'url' => $this->Url->build(['action' => 'uploadFile', '_base' => false])]); ?>
<?php /* サーバへ送信する情報はjs側で生成する。CSRFトークン生成のためFormは作成しておく。 */ ?>
<?= $this->AspitFood->hidden('registerMethod', ['value' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
<div id="uploadMainArea">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>アップロード方法</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('registerMethodKubun', [1 => '上書き', 2 => '合算']) ?>
            </td>
        </tr>
    </table>
    <div>↓アップロードしたいファイルをここにドロップ、または参照ボタンからファイルを追加してください。</div>
    <table id="detailTable_uploadForm" class="criteria-table">
        <thead>
        <tr>
            <td>
                <div id="fileDropArea" class="file-drop-area"></div>
            </td>
        </tr>
        </thead>
        <tbody>
        <tr id="fileUploadTemplate_1">
            <td class="border-less">
                <?= $this->AspitFood->fileSelectButton('fileSelectButton_1') ?>
                <?= $this->AspitFood->fileCancelButton('fileCancelButton_1') ?>
                <label id="fileNameLabel_1" class="file-name-label">選択されていません</label>
                <?= $this->AspitFood->file('uploadFile_1', ['class' => 'width-full upload-file-select display-none', 'accept' => '.csv']) ?>
            </td>
        </tr>
        <tr id="fileUploadTemplate_---ID---" class="display-none">
            <td class="border-less">
                <?= $this->AspitFood->fileSelectButton('fileSelectButton_---ID---') ?>
                <?= $this->AspitFood->fileCancelButton('fileCancelButton_---ID---') ?>
                <label id="fileNameLabel_---ID---" class="file-name-label">選択されていません</label>
                <?= $this->AspitFood->file('uploadFile_---ID---', ['class' => 'width-full upload-file-select display-none', 'accept' => '.csv']) ?>
            </td>
        </tr>
        </tbody>
    </table>
    <div class="flexbox-flex-start">
        <div class="information-message text">
            ※ファイルサイズが<?= h(Tgf530Controller::UPLOAD_FILE_SIZE_MAX_MB) ?>MBよりも大きい場合、取込みできません。<br/>
            <span class="indent"></span>大きなデータをアップロードされたい場合、アスピット担当営業までご連絡ください。<br/>
            ※一度に行えるアップロードのファイル数は<?= Tgf530Controller::MAX_UPLOAD_FILE_COUNT ?>までとなります。<br/>
        </div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionUploadFile" class="reset-criteria-button text-button">
                送 信
            </div>
        </div>
        <div id="actionResetButtonArea">
            <div id="actionResetUploadMain" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
    </div>
</div>
<input type="hidden" id="uploadMode" value="uploadForm">

</body>
</html>
