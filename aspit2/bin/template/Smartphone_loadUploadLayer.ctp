<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「{ProgramName}」の{ActionName}のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version  {History}
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード用のレイヤが複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
?>

<div id="layerContainer_{methodName}" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">アップロード</div>
        <div>
            <div id="actionCloseLayer_{methodName}" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_{methodName}" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_{methodName}" class="notice-message"></span>
        </div>
    </div>
    <iframe id="iframeUpload" name="iframeUpload"></iframe>
</div>
