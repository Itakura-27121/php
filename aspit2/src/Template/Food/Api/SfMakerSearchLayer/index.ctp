<?php
//インポート
use App\View\AspitFoodView;

/**
 * 食の安心用の「メーカー」検索レイヤの検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 * @version  Rev 24.8.29  V2A9-1114 【保守対応】メーカー名検索について（help-12261） by 川村
 */
$layerCloserClass = 'layer-closer-3';
?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">メーカー検索</div>
    </div>
    <div id="searchSfMaker_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchSfMaker_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->AspitFood->formCreate(null, ['id' => 'searchSfMaker_criteriaForm', 'url' => '/food/api/sf-maker-search-layer/load-layer-meisai', 'type' => 'post']); ?>
    <table id="searchSfMaker_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25], ['val' => 10]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>名称</label>
            </td>
            <td>
                ＊ <input type="text" name="name" title="名称" maxlength="30" class="search-layer-criteria-name" value=""/>
                ＊
            </td>
        </tr>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <div class="flexbox-space-between">
        <div id="searchSfMaker_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchSfMaker_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchSfMaker_meisaiContainer">
    </div>
</div>
