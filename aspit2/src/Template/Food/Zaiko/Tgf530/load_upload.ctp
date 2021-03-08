<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「棚卸データアップロード」のアップロード領域のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード領域が複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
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
