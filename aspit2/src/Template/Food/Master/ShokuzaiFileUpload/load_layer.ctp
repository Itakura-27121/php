<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「食材ファイルアップロード」レイヤ
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var string        $accept
 * @var int           $limitSizeMB
 * @var mixed[]       $fileInfo
 *
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
$uploadFilesUrl = $this->Url->build(['controller' => 'ShokuzaiFileUpload', 'action' => 'uploadFiles', 'prefix' => 'food/master', '_base' => false]);
$editable = !($requestData['isReadOnly']);
?>
<div id="shokuzaiFileUpload_container" class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">ファイル登録</div>
    </div>
    <div id="shokuzaiFileUpload_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="shokuzaiFileUpload_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'shokuzaiFileUpload_criteriaForm', 'type' => 'file', 'url' => $uploadFilesUrl]); ?>
    <?php if ($fileInfo['fileId0Url']): ?>
        <table class="search-layer-file-table">
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>食の安心登録画像</label>
                </td>
                <td>
                    <div id="shokuzaiFileUpload_file0Container" class="shokuzai-file-upload-image-container"><img
                                id="shokuzaiFileUpload_file0Image" src="" alt="" title=""/></div>
                </td>
            </tr>
        </table>
    <?php endif; ?>
    <table class="search-layer-file-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>ファイル１（メイン）</label>
            </td>
            <td>
                <div id="shokuzaiFileUpload_file1Container" class="shokuzai-file-upload-image-container"><img
                            id="shokuzaiFileUpload_file1Image" src="" alt="" title=""/></div>
            </td>
        </tr>
        <tr>
            <td>
                <?php if ($editable): ?>
                    <?= $this->AspitFood->fileSelectButton("shokuzaiFileUpload_file1Select") ?>
                    <?= $this->AspitFood->fileCancelButton("shokuzaiFileUpload_file1Cancel") ?>
                <?php endif; ?>
                <label id="shokuzaiFileUpload_file1Name" class="file-name-label">選択されていません</label>
                <?= $this->AspitFood->file("shokuzaiFileUpload_file1", ["class" => "upload-file-select display-none", "accept" => $accept]) ?>
            </td>
        </tr>
    </table>
    <?php /* 発注入力画面は今回対応していないので、当面非表示 ?>
    <div class="multiple-lines-text">
        ※ファイル１は、発注時に参照可能なファイルとして使用します。<br>
        ただし、「食の安心」に画像の登録がある場合はそちらを優先して表示します。
    </div>
    <?php */ ?>
    <table class="search-layer-file-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>ファイル２</label>
            </td>
            <td>
                <div id="shokuzaiFileUpload_file2Container" class="shokuzai-file-upload-image-container"><img
                            id="shokuzaiFileUpload_file2Image" src="" alt="" title=""/></div>
            </td>
        </tr>
        <tr>
            <td>
                <?php if ($editable): ?>
                    <?= $this->AspitFood->fileSelectButton("shokuzaiFileUpload_file2Select") ?>
                    <?= $this->AspitFood->fileCancelButton("shokuzaiFileUpload_file2Cancel") ?>
                <?php endif; ?>
                <label id="shokuzaiFileUpload_file2Name" class="file-name-label">選択されていません</label>
                <?= $this->AspitFood->file("shokuzaiFileUpload_file2", ["class" => "upload-file-select display-none", "accept" => $accept]) ?>
            </td>
        </tr>
    </table>
    <table class="search-layer-file-table">
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>ファイル３</label>
            </td>
            <td>
                <div id="shokuzaiFileUpload_file3Container" class="shokuzai-file-upload-image-container"><img
                            id="shokuzaiFileUpload_file3Image" src="" alt="" title=""/></div>
            </td>
        </tr>
        <tr>
            <td>
                <?php if ($editable): ?>
                    <?= $this->AspitFood->fileSelectButton("shokuzaiFileUpload_file3Select") ?>
                    <?= $this->AspitFood->fileCancelButton("shokuzaiFileUpload_file3Cancel") ?>
                <?php endif; ?>
                <label id="shokuzaiFileUpload_file3Name" class="file-name-label">選択されていません</label>
                <?= $this->AspitFood->file("shokuzaiFileUpload_file3", ["class" => "upload-file-select display-none", "accept" => $accept]) ?>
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
    <?php if ($editable): ?>
        <div class="flexbox-center">
            <div id="shokuzaiFileUpload_upload" class="request-layer-action-button text-button">
                ファイル登録
            </div>
        </div>
    <?php endif; ?>
    <?= $this->Form->end(); ?>
    <?= $this->AspitFood->hidden("LIMIT_SIZE_MB", ["val" => $limitSizeMB]); ?>
</div>
