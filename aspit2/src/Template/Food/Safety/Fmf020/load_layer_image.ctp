<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の画像登録用レイヤのCTPファイル。
 *
 * ※『「食材ファイルアップロード」レイヤ（shokuzaiFileUpload）』を参考に個別作成
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $requestData
 * @var string        $accept
 * @var int           $limitSizeMB
 * @var array         $fileInfo
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
$uploadFilesUrl = $this->Url->build(['controller' => 'fmf020', 'action' => 'uploadFiles', 'prefix' => 'food/safety', '_base' => false]);
?>

<div id="shokuzaiFileUpload_container">
    <div class="flexbox-space-between">
        <div class="title-main">画像登録</div>
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="shokuzaiFileUpload_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="shokuzaiFileUpload_messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL) : ?>
        <?= $this->Form->create(NULL, ['id' => 'shokuzaiFileUpload_criteriaForm', 'type' => 'file', 'url' => $uploadFilesUrl]); ?>
        <table class="search-layer-file-table">
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>画像ファイル</label>
                </td>
                <td>
                    <div id="shokuzaiFileUpload_fileContainer" class="shokuzai-file-upload-image-container">
                        <img id="shokuzaiFileUpload_fileImage" src="" alt="" title=""/>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <?= $this->AspitFood->fileSelectButton("shokuzaiFileUpload_fileSelect") ?>
                    <?= $this->AspitFood->fileCancelButton("shokuzaiFileUpload_fileCancel") ?>
                    <label id="shokuzaiFileUpload_fileName" class="file-name-label">選択されていません</label>
                    <?= $this->AspitFood->file("shokuzaiFileUpload_file", ["class" => "upload-file-select display-none", "accept" => $accept]) ?>
                </td>
            </tr>
        </table>
        <canvas id="shokuzaiFileUpload_workCanvas" class="display-none"></canvas>
        <?php foreach ($fileInfo as $name => $value): ?>
            <input type="hidden" id="shokuzaiFileUpload_<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endforeach; ?>
        <?php foreach ($requestData as $name => $value): ?>
            <input type="hidden" id="shokuzaiFileUpload_<?= h($name) ?>" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endforeach; ?>
        <div class="multiple-lines-text-red">
            ※ご注意<br>
            本画面で登録した画像やドキュメントのファイルは、ASPITシステムでのコピー・バックアップは行いません。<br>
            誤ってファイルを上書き登録した場合など、必要なファイルが消えた場合に以前のファイルは復旧できませんので、<br>
            必要なファイルはお客様で管理いただくようお願いいたします。
        </div>
        <div class="flexbox-center">
            <div id="shokuzaiFileUpload_upload" class="request-layer-action-button text-button">
                画像登録
            </div>
        </div>
        <?= $this->Form->end(); ?>
        <?= $this->AspitFood->hidden("LIMIT_SIZE_MB", ["val" => $limitSizeMB]); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="shokuzaiFileUpload_resultCode" value="<?= h($resultCode) ?>"/>
