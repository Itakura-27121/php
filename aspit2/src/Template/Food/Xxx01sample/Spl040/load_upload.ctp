<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「サンプル画面(アップロード)」のアップロードHTMLのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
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
    <iframe id="iframeUpload" name="iframeUpload" scrolling="no"></iframe>
</div>
