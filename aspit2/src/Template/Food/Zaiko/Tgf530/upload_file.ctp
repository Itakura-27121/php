<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「棚卸データアップロード」のファイルアップロード処理によるアップロード<iframe>内のファイルアップロード処理後画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $program_css
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var string        $batchId
 * @var string        $shoriId
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード<iframe>が複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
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

<?php if ($resultMessage): ?>
    <div class="flexbox-center message-container">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
<?php endif; ?>
<input type="hidden" id="uploadMode" value="uploadFile">
<?= $this->AspitFood->hidden("resultCode", ["value" => $resultCode]) ?>
<?= $this->AspitFood->hidden("uploadBatchId", ["value" => $batchId]) ?>
<?= $this->AspitFood->hidden("uploadShoriId", ["value" => $shoriId]) ?>

</body>
</html>
