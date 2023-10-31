<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材一覧」のアップロードレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version  Rev 23.6.6   V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

?>

<div id="layerContainer_loadUploadLayer">
    <div class="flexbox-space-between">
        <div class="title-main">アップロード</div>
        <div>
            <div id="actionCloseLayer_loadUploadLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadUploadLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadUploadLayer" class="notice-message"></span>
        </div>
    </div>
    <iframe id="iframeUpload" name="iframeUpload"></iframe>
</div>
