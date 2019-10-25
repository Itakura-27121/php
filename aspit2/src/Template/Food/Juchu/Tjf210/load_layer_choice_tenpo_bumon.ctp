<?php
//インポート
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「食材別/店舗別出荷入力」の店舗部門選択レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */
?>

<div id="layerContainer_loadLayerChoiceTenpoBumon">
    <div class="flexbox-flex-end">
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">店舗・部門選択</div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerChoiceTenpoBumon" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerChoiceTenpoBumon" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerChoiceTenpoBumon', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerChoiceTenpoBumon">
            <table id="criteriaTable_loadLayerChoiceTenpoBumon" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        表示件数
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['id' => 'pageLimit_loadLayerChoiceTenpoBumon', 'val' => 10]); ?>
                        件
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">店舗コード</td>
                    <td>
                        <?= $this->AspitFood->text('tenpoCodeFrom', 4, ['id' => 'tenpoCode_loadLayerChoiceTenpoBumon', 'class' => 'numeric-4']); ?>
                        ～
                        <?= $this->AspitFood->text('tenpoCodeTo', 4, ['id' => 'tenpoCode_loadLayerChoiceTenpoBumon', 'class' => 'numeric-4']); ?>
                    </td>
                    <td class="criteria-cell-label">店舗名</td>
                    <td>
                        ＊ <?= $this->AspitFood->text('tenpoName', 50, ['id' => 'tenpoName_loadLayerChoiceTenpoBumon', 'class' => 'search-name']) ?>
                        ＊
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">部門コード</td>
                    <td>
                        <?= $this->AspitFood->text('bumonCodeFrom', 4, ['id' => 'bumonCode_loadLayerChoiceTenpoBumon', 'class' => 'numeric-4']); ?>
                        ～
                        <?= $this->AspitFood->text('bumonCodeTo', 4, ['id' => 'bumonCode_loadLayerChoiceTenpoBumon', 'class' => 'numeric-4']); ?>
                    </td>
                    <td class="criteria-cell-label">部門名</td>
                    <td>
                        ＊ <?= $this->AspitFood->text('bumonName', 50, ['id' => 'bumonName_loadLayerChoiceTenpoBumon', 'class' => 'search-name']) ?>
                        ＊
                    </td>
                </tr>
                </tbody>
            </table>
            <?php foreach ($requestData as $name => $value): ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endforeach; ?>
            <div class="flexbox-space-between">
                <div id="loadLayerChoiceTenpoBumon_actionClearCriteria" class="clear-layer-criteria-button text-button">
                    クリア
                </div>
                <div id="loadLayerChoiceTenpoBumon_actionSearch" class="request-layer-action-button text-button">
                    検索
                </div>
            </div>
        </div>
        <input type="hidden" name="choice" value="tenpo_bumon"/>
        <?= $this->AspitFood->formEnd(); ?>

        <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
        <div id="loadLayerChoiceTenpoBumon_meisaiContainer">
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerChoiceTenpoBumon" value="<?= h($resultCode) ?>"/>
