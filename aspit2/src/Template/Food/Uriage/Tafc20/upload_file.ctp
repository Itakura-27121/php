<?php
//インポート
use App\Controller\Food\Uriage\Tafc20Controller;
use App\View\AspitFoodView;

/**
 * <iframe>の中なので、DocTypeから書いてある
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $program_css
 * ・コントローラーで設定したView変数
 * @var mixed[]       $uriagePatternInfo
 * @var int           $uploadFlg
 * @var int           $resultCode
 * @var string        $batchId
 * @var string        $shoriId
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
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css($aspit_food_css) . PHP_EOL ?>
    <?= $this->Html->css($category_css) . PHP_EOL ?>
    <?= $this->Html->css($program_css) . PHP_EOL ?>
</head>
<body id="iframeUploadBody">
<!--アップロードフォームコンテンツ-->
<?= $this->Form->create(NULL, ['id' => 'uploadMainForm', 'type' => 'file', 'action' => 'uploadFile', 'target' => 'iframeUpload']); ?>
<div id="uploadMainArea">
    <table id="uploadMainTable" class="detail-table">
        <thead>
        <tr>
            <td>データ種別名</td>
            <td>取込フォーマット</td>
            <td>送信ファイル</td>
        </tr>
        </thead>
        <tbody>
        <?php if ($uriagePatternInfo): ?>
            <?php foreach ($uriagePatternInfo as $key => $row): ?>
                <tr>
                    <td>
                        <span><?= h($row['ﾃﾞｰﾀ種別名']) ?></span>
                        <?= $this->AspitFood->hidden("dataKindName_" . $key, ["class" => "data-kind-name", "value" => $row['ﾃﾞｰﾀ種別名']]) ?>
                        <?= $this->AspitFood->hidden("dataKind_" . $key, ["class" => "data-kind", "value" => $row['ﾃﾞｰﾀ種別']]) ?>
                    </td>
                    <td>
                        <span><?= h(($row['企業設定フラグ'] === "1" ? "設定有り" : "標準")) ?></span>
                    </td>
                    <td>
                        <?= $this->AspitFood->fileSelectButton("fileSelectButton_".$key) ?>
                        <?= $this->AspitFood->fileCancelButton("fileCancelButton_".$key) ?>
                        <label class="file-name-label"></label>
                        <?= $this->Form->file("uploadFileSelect_" . $key, ["class" => "width-full upload-file-select display-none", "accept" => ".csv"]) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <div class="flexbox-flex-start">
        <div class="information-message text">
            ※既に同じ店舗、同じ売上日のデータが存在する場合、アップロード内容で上書きされます。<br/>
            ※アップロード時に「エラー」となった場合、「店舗」および「売上日」単位で取込みされません。<br/>
            ※ファイルサイズが<?= h(Tafc20Controller::CON_FILE_SIZE_MAX_MB) ?>MBよりも大きい場合、取込みできません。<br/>
            <span class="indent"></span>大きなデータをアップロードされたい場合、アスピット担当営業までご連絡ください。
        </div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionSubmitUploadMain" class="reset-criteria-button text-button">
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
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"><?= lfToBr(h(getAspitMessage($resultCode))) ?></span>
    </div>
</div>
<?= $this->AspitFood->hidden("uploadFlg", ["value" => $uploadFlg]) ?>
<?= $this->AspitFood->hidden("dataKindCount", ["value" => Count($uriagePatternInfo)]) ?>
<?= $this->AspitFood->hidden("uploadBatchId", ["value" => $batchId]) ?>
<?= $this->AspitFood->hidden("uploadShoriId", ["value" => $shoriId]) ?>
<?= $this->AspitFood->hidden("resultCode", ["value" => $resultCode]) ?>
<?= $this->Form->end(); ?>
</body>
</html>

