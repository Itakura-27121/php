<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「業者食材一覧」のアップロードレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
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
    <label class="description link-text">
        アップロードで仕入先食材コードを更新するには？
        <input type="hidden" class="id" value="description_fileUpload">
    </label>
</div>