<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「従業員マスタ」のファイルアップロード処理によるアップロード<iframe>内のファイルアップロード処理後画面のCTPファイル。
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
 * @var string        $dataType
 * @version  Rev 24.6.10  V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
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

<?php if ($resultMessage): ?>
    <div class="flexbox-center message-container">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
<?php endif; ?>
<input type="hidden" id="uploadMode" value="uploadFile">
<?= $this->AspitFood->hidden("resultCode", ["value" => $resultCode]) ?>
<?= $this->AspitFood->hidden("uploadBatchId", ["value" => $batchId]) ?>
<?= $this->AspitFood->hidden("uploadShoriId", ["value" => $shoriId]) ?>
<?= $this->AspitFood->hidden("dataType", ["value" => $dataType]) ?>

</body>
</html>
