<?php
//インポート
use App\Controller\Food\Master\Tmfd50Controller as Tmfd50Controller;
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」の画像登録用レイヤのCTPファイル。
 *
 * ※『「商品情報登録」の画像登録用レイヤ』を参考に作成
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $existingImage
 * @var string        $fileIdUrl
 * @version  Rev 25.6.30  V2A9-1188 FC請求書への印影登録（s-1403）新規作成 by 高柳
 * @version  Rev 25.10.17 V2A9-1273 印影アップロード後に請求書発行エラー(help-14650) by 高柳
 */
$accept = implode(',', Tmfd50Controller::EXTENSION_LIST);
$uploadFilesUrl = $this->Url->build(['controller' => 'tmfd50', 'action' => 'uploadFiles', 'prefix' => 'food/master', '_base' => false]);
?>

<div id="fileUpload_container">
    <div class="flexbox-space-between">
        <div class="title-main">印影アップロード</div>
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="fileUpload_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="fileUpload_messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL) : ?>
        <?= $this->Form->create(NULL, ['id' => 'fileUpload_criteriaForm', 'type' => 'file', 'url' => $uploadFilesUrl]); ?>
        <table class="search-layer-file-table">
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    印影
                </td>
                <td>
                    <div id="fileUpload_fileContainer" class="file-upload-image-container">
                        <img id="fileUpload_fileImage"
                             src="<?= $existingImage ? h($existingImage['webPath']) : '' ?>"
                             alt=""
                             title=""/>
                    </div>
                </td>
            </tr>
            <tr>
                <td style="word-wrap: break-word;">
                    <?= $this->AspitFood->fileSelectButton("fileUpload_fileSelect") ?>
                    <?= $this->AspitFood->fileCancelButton("fileUpload_fileCancel") ?>
                    <span id="fileUpload_fileName" class="file-name-label">選択されていません</span>
                    <?= $this->AspitFood->file("fileUpload_file", ["class" => "upload-file-select display-none", "accept" => $accept]) ?>
                </td>
            </tr>
        </table>
        <canvas id="fileUpload_workCanvas" class="display-none"></canvas>
        <input type="hidden" id="fileUpload_fileIdName" value="<?= $existingImage ? h($existingImage['fileName']) : '' ?>"/>
        <div class="multiple-lines-text-red">
            ※社印イメージは、背景透過PNGの形式でアップロードする必要があります<br/>
            ※ファイル名の上限は全角<?= Tmfd50Controller::LIMIT_FILENAME_LENGTH ?>文字です
        </div>
        <div class="flexbox-center">
            <div id="fileUpload_upload" class="request-layer-action-button text-button">
                登録
            </div>
            <div id="fileUpload_delete" class="request-layer-action-button text-button">
                削除
            </div>
        </div>
        <?= $this->Form->end(); ?>
        <?= $this->AspitFood->hidden("LIMIT_SIZE_MB", ["val" => Tmfd50Controller::LIMIT_SIZE_MB]); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadImageLayer" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultMessage_loadImageLayer" value="<?= h($resultMessage) ?>"/>
