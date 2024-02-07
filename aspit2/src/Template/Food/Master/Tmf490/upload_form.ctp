<?php
//インポート
use App\Controller\Food\Master\Tmf490Controller;
use App\View\AspitFoodView;

/**
 * 「業者食材一覧」のアップロード<iframe>内のアップロードフォームのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $program_css
 * @var bool          $isDisplayPerTenpoDownloadButton
 * @var bool          $isChoai
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 吉村
 * @version  Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 */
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

<?php /*▼▼▼ ファイルアップロード用のフォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'uploadForm', 'type' => 'file', 'target' => 'iframeUpload', 'url' => $this->Url->build(['action' => 'uploadFile', '_base' => false])]); ?>
<div id="uploadMainArea">
    <table id="detailTable_loadLayerUpload" class="criteria-table">
        <?php if ($isChoai): ?>
            <tr>
                <td class="criteria-cell-label">ファイル区分</td>
                <td>
                    店舗毎単価
                    <?= $this->AspitFood->hidden('fileKbn', ['val' => 2]); ?>
                </td>
            </tr>
        <?php elseif ($isDisplayPerTenpoDownloadButton): ?>
            <tr>
                <td class="criteria-cell-label">ファイル区分</td>
                <td>
                    <?= $this->AspitFood->radio('fileKbn', [1 => '食材', 2 => '店舗毎単価'], ['val' => 1]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">送信ファイル</td>
            <td>
                <?= $this->AspitFood->fileSelectButton("fileSelectButton") ?>
                <?= $this->AspitFood->fileCancelButton("fileCancelButton") ?>
                <label id="fileNameLabel" class="file-name-label">選択されていません</label>
                <?= $this->Form->file("uploadFile", ["id" => "uploadFile", "class" => "width-full upload-file-select display-none", "accept" => ".csv"]) ?>
                <?= $this->AspitFood->hidden('isChoai', ['val' => $isChoai]); ?>
            </td>
        </tr>
    </table>
    <div class="multiple-lines-text-red">
        ※アップロード可能なファイルサイズは、<?= Tmf490Controller::CON_FILE_SIZE_MAX_MB ?>MBまでです。
    </div>
    <div class="flexbox-flex-end">
        <div class="text-button command-button request-action-button" id="actionSubmitUploadMain">
            送信
        </div>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="uploadMode" value="uploadForm">
</body>
</html>
