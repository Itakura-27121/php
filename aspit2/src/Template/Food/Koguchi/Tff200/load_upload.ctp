<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「経費実績データアップロード」のアップロードHTMLのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version Rev 19.10.21 No.19_016 経費実績データアップロード 新規作成 by 廣瀬
 */
?>

<div id="uploadContainer_loadUpload">
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadUpload" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadUpload" class="notice-message"></span>
        </div>
    </div>
    <iframe id="iframeUpload" name="iframeUpload"></iframe>
</div>
