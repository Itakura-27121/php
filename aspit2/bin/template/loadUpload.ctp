<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「{ProgramName}」の{ActionName}のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version  {History}
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード領域が複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
?>

<div id="uploadContainer_{methodName}">
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_{methodName}" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_{methodName}" class="notice-message"></span>
        </div>
    </div>
    <iframe id="iframeUpload" name="iframeUpload"></iframe>
</div>
