<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細あり)」のファイルアップロード処理によるアップロード<iframe>内のファイルアップロード処理後画面のCTPファイル。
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
 * @version Rev 24.3.8 V2A9-276 有休管理新機能の追加（s-1106）新規作成 by 吉田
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
</head>
<body id="iframeUploadBody">

<?php if ($resultMessage): ?>
    <div class="flexbox-center message-container">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
<?php endif; ?>
<?php if ($dataType === '1' && $resultCode === CODE_SUCCESSFUL): ?>
    <div class="flexbox-center" id="jugyoinUploadResult">
            <div class="notice-message">
                <div>
                    正常に送信されました。
                </div>
                <div>
                    所属区分、または人件費項目(交通費区分含む)、単価項目を変更された場合は<br>
                    変更前に人件費に関わるメニューにて更新処理を行っている場合など、<br>
                    計算結果が異なってくる場合がありますので、<br>
                    必要に応じて「違算人件費チェック/再計算」で再計算処理を行ってください。
                </div>
            </div>
    </div>
    <div class="flexbox-center">
        <div id="actionMoveToTbf320" class="clear-layer-criteria-button text-button">
            違算人件費チェック/再計算へ
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="uploadMode" value="uploadFile">
<?= $this->AspitFood->hidden("resultCode", ["value" => $resultCode]) ?>
<?= $this->AspitFood->hidden("uploadBatchId", ["value" => $batchId]) ?>
<?= $this->AspitFood->hidden("uploadShoriId", ["value" => $shoriId]) ?>
<?= $this->AspitFood->hidden("dataType", ["value" => $dataType]) ?>

</body>
</html>
