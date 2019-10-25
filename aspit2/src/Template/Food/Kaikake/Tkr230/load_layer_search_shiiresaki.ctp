<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「請求書・支払通知書発行」の仕入先検索レイヤーのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @version Rev 19.6.3   No19_006  No.19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) 新規作成 by 村井
 */

?>
<div id="layerContainer_loadLayerSearchShiire" class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div id="actionCloseLayer_loadLayerSearchShiire" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">仕入先検索</div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchShiiresaki_criteriaForm', 'type' => 'post']); ?>
    <table id="criteriaTable_loadLayerSearchShiire" class="search-layer-criteria-table">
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
                <label>仕入先CD</label>
            </td>
            <td>
                <?= $this->AspitFood->text('shiiresakiCodeFrom', 8,
                    ['id' => 'shiiresakiCodeFrom_loadLayerSearchShiire', 'class' => 'numeric-8']); ?>
                ～
                <?= $this->AspitFood->text('shiiresakiCodeTo', 8,
                    ['id' => 'shiiresakiCodeTo_loadLayerSearchShiire', 'class' => 'numeric-8']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>請求書社名</label>
            </td>
            <td>
                ＊ <?= $this->AspitFood->text('shiiresakiName', 30,
                    ['id' => 'shiiresakiName_loadLayerSearchShiire', 'class' => 'search-layer-criteria-name']); ?>
                ＊
            </td>
        </tr>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <div class="flexbox-space-between">
        <div id="actionClearCriteria_loadLayerSearchShiire" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="actionSearch_loadLayerSearchShiire" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>
    <div id="messageContainer_loadLayerSearchShiire" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerSearchShiire" class="notice-message"></span>
        </div>
    </div>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="meisaiContainer_loadLayerSearchShiire">
    </div>
</div>
