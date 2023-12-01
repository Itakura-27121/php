<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品データ照会」のアップロードフォームによるアップロード<iframe>内のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $program_css
 * ・コントローラーで設定したView変数
 * @var array        $approvalRoute
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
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

<?php if (count($approvalRoute) > 1): ?>
    <div id="uploadMainArea">
        <table id="detailTable_uploadForm" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">承認ルート</td>
                <td>
                    <?= $this->AspitFood->select('approveRouteSelect', $approvalRoute,
                        ['multiple' => false, 'class' => 'width-full']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">送信ファイル</td>
                <td>
                    <?= $this->AspitFood->fileSelectButton("fileSelectButton") ?>
                    <?= $this->AspitFood->fileCancelButton("fileCancelButton") ?>
                    <span id="fileNameLabel" class="file-name-label">選択されていません</span>
                    <?= $this->Form->file("uploadFile", ["id" => "uploadFile", "class" => "width-full upload-file-select display-none", "accept" => ".zip"]) ?>
                </td>
            </tr>
        </table>
        <div class="multiple-lines-text-red">
            ※アップロード可能なファイルサイズは、５MBまでです。
        </div>
        <div class="flexbox-flex-end">
            <div class="text-button command-button request-action-button" id="actionUploadFile">
                送信
            </div>
        </div>
    </div>
<?php else: ?>
    <div id="divUploadLayerNotRoute" class="notice-message">
        承認ルートが登録されていないため、アップロードが使用できません。
    </div>
<?php endif; ?>

<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="uploadMode" value="uploadForm">

</body>
</html>
