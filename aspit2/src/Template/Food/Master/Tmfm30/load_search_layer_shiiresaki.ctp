<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「食材マスタ削除条件設定」の仕入先検索レイヤ　検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 */
$this->loadHelper('AspitFood');

$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="title-main layer-title-container flexbox-flex-start">
        仕入先検索
    </div>
    <div id="shiiresakiContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchTarget_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'shiiresaki_criteriaForm', 'type' => 'post']); ?>
    <table id="searchTarget_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25], ['id' => 'pageLimit_shiiresaki', 'val' => 10]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>コード</label>
            </td>
            <td>
                <input type="text" id="codeFrom_shiiresaki" name="codeFrom" title="コード(開始)" maxlength="8"
                       class="numeric-8"
                       value=""/>
                ～
                <input type="text" id="codeTo_shiiresaki" name="codeTo" title="コード(終了)" maxlength="8" class="numeric-8"
                       value=""/>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>名称</label>
            </td>
            <td>
                ＊ <input type="text" id="name_shiiresaki" name="name" title="名称" maxlength="30"
                         class="search-layer-criteria-name" value=""/>
                ＊
            </td>
        </tr>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <div class="flexbox-space-between">
        <div id="shiiresaki_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="shiiresaki_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchTarget_meisaiContainer">
    </div>
</div>
