<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 * @var mixed[]       $kintaiTotalPatternList
 * @var mixed[]       $kintaiTotalItemList
 * @var mixed[]       $patternDetailList
 */
?>

<div id="layerContainer_loadLayerPdfPattern" style="height: <?= ($this->isPc()) ? '480' : '550' ?>px;">
    <div class="flexbox-space-between">
        <div class="title-main">帳票出力パターン</div>
        <div>
            <div id="actionCloseLayer_loadLayerPdfPattern" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerPdfPattern" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerPdfPattern" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerPdfPattern', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerPdfPattern">
        <table id="patternTable" class="criteria-table" style="margin-top: 10px;">
            <tr>
                <td class="criteria-cell-label pattern-name" nowrap>
                    <label>パターン名</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('patternList', $kintaiTotalPatternList, ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->text('patternName', 30, ['val' => '', 'style' => 'margin-top: 10px;width: 260px;']) ?>
                </td>
            </tr>
        </table>
        <?php foreach ($patternDetailList as $key => $value): ?>
            <?= $this->AspitFood->hidden('hidPatternForPattern_' . h($key), ['val' => h(implode(',', $value))]); ?>
        <?php endforeach; ?>
        <table id="patternTable" class="criteria-table" style="margin-top: 15px;margin-bottom: 10px;">
            <tr>
                <td class="criteria-cell-label item">
                    <label>①</label>
                </td>
                <td class="criteria-cell-label item">
                    <label>②</label>
                </td>
                <td class="criteria-cell-label item">
                    <label>③</label>
                </td>
            </tr>
            <tr>
                <td class="cell-criteria-field item">
                    <div class="item-radio">
                        <?= $this->AspitFood->radio('item1', $kintaiTotalItemList); ?>
                    </div>
                </td>
                <td class="cell-criteria-field item">
                    <div class="item-radio">
                        <?= $this->AspitFood->radio('item2', $kintaiTotalItemList); ?>
                    </div>
                </td>
                <td class="cell-criteria-field item">
                    <div class="item-radio">
                        <?= $this->AspitFood->radio('item3', $kintaiTotalItemList); ?>
                    </div>
                </td>
            </tr>
        </table>
        <div class="flexbox-flex-end">
            <div class="text-button request-action-button" id="actionUpdate_loadLayerPdfPattern">
                更新
            </div>
            <div class="text-button request-action-button" id="actionDelete_loadLayerPdfPattern">
                削除
            </div>
        </div>
    </div>
        <?= $this->AspitFood->hidden('shoriMode', ['val' => '']); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerPdfPattern" value="<?= h($resultCode) ?>"/>
