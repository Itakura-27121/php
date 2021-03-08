<?php
//インポート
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
<div id="uploadMainArea">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>アップロード方法</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('isOverwrite', [1 => '上書き', 0 => '合算']) ?>
            </td>
        </tr>
    </table>
    <div>↓アップロードしたいファイルをここにドロップ、または参照ボタンからファイルを追加してください。</div>
    <table id="detailTable_uploadForm" class="criteria-table">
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
                <?= $this->AspitFood->file("tanaoroshiDataUpload", ["class" => "upload-file-select display-none", "accept" => ".csv"]) ?>
            </td>
        </tr>
    </table>
    <div class="flexbox-flex-end">
        <div class="text-button command-button request-action-button" id="actionUploadFile">
            送信
        </div>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="uploadMode" value="uploadForm">

</body>
</html>
