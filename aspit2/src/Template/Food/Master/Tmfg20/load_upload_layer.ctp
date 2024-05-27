<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」のアップロードレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード用のレイヤが複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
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
