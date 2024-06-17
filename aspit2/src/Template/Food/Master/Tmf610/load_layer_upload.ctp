<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「従業員マスタ」のアップロードレイヤのCTPファイル。
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $subTitle
 * @var string        $fcmode
 * @version  Rev 24.6.10  V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */
?>

<div id="layerContainer_loadLayerUpload" class="base-color-border">
    <div class="flexbox-space-between">
        <div>
            <div class="title-main">従業員アップロード</div>
            <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
        </div>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf320Form', 'type' => 'post', 'url' => '/food/kintai/tbf320' . ($isPopup ? '?popup=1' : '')]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->formEnd(); ?>
