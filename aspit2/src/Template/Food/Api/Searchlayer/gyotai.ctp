<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「業態」検索レイヤ の検索部
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 *
 * @version  Rev 19.4.22  No.18_015 業態検索レイヤの実装 by 松尾
 */
$this->loadHelper('AspitFood');

$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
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
        <div class="title-main">業態検索</div>
    </div>
    <div id="searchGyotai_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchGyotai_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchGyotai_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <table id="searchGyotai_criteriaTable" class="search-layer-criteria-table">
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
                <label>コード</label>
            </td>
            <td>
                <input type="text" name="codeFrom" title="コード(開始)" maxlength="4" class="numeric-4"
                       value=""/>
                ～
                <input type="text" name="codeTo" title="コード(終了)" maxlength="4" class="numeric-4"
                       value=""/>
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
        <div id="searchGyotai_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchGyotai_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchGyotai_meisaiContainer">
    </div>
</div>
