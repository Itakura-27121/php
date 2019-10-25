<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「企業食材一覧」のアップロードレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 */
?>

<div id="layerContainer_loadLayerUpload" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">アップロード</div>
        <div>
            <div id="actionCloseLayer_loadLayerUpload" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerUpload" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerUpload" class="notice-message"></span>
        </div>
    </div>
    <iframe id="iframeUpload" name="iframeUpload" scrolling="no"></iframe>
</div>