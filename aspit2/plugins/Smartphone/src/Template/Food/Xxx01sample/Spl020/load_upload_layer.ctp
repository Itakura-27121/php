<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細あり)」のアップロードレイヤのCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: ※アップロード用のレイヤが複数存在するパターンは想定されていません。
//TODO: ※その場合はidやnameの設定に細心の注意を払って修正してください。
?>

<div id="layerContainer_loadUploadLayer" class="base-color-border">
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
    <iframe id="iframeUpload" name="iframeUpload" scrolling="no"></iframe>
</div>
