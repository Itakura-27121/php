<?php
//インポート
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の商品情報選択のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $requestData
 * @var int           $pageLimit
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerShohinInfoSelect">
    <div class="flexbox-space-between">
        <div class="title-main">商品情報選択</div>
        <div>
            <div id="actionCloseLayer_loadLayerShohinInfoSelect" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="criteria-none-tab-area">
        <div id="actionResetCriteria_loadLayerShohinInfoSelect" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShohinInfoSelect', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerShohinInfoSelect">
            <table id="criteriaTable_loadLayerShohinInfoSelect" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        表示件数
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->numberselect('pageLimit_loadLayerShohinInfoSelect', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                        件
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">メーカー名</td>
                    <td>
                        ＊ <?= $this->AspitFood->text('makerName', 50, ['class' => 'search-layer-criteria-name']); ?> ＊
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">メーカーコード</td>
                    <td>
                        <?= $this->AspitFood->text('makerCode', 10, ['id' => 'makerCode_loadLayerShohinInfoSelect', 'class' => 'numeric-15']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">メーカープライベートコード</td>
                    <td>
                        <?= $this->AspitFood->text('makerPrivateCode', 13, ['id' => 'makerPrivateCode_loadLayerShohinInfoSelect', 'class' => 'numeric-15']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">共通商品コード</td>
                    <td>
                        <?= $this->AspitFood->text('janCode', 13, ['id' => 'janCode_loadLayerShohinInfoSelect', 'class' => 'numeric-15']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">商品名称</td>
                    <td>
                        ＊ <?= $this->AspitFood->text('shohinName', 100, ['class' => 'search-layer-criteria-name']); ?> ＊
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <span>最終更新日付</span>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->nengappi('updateDate_loadLayerShohinInfoSelect', 1900, 2999,
                            '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                        <div id="noDate_loadLayerShohinInfoSelect" class="text-button input-button normal-color-button">指定無し</div>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div class="text-button clear-layer-criteria-button" id="actionResetCriteria_loadLayerShohinInfoSelect">
                    クリア
                </div>
                <div class="text-button request-layer-action-button" id="actionInsert_loadLayerShohinInfoSelect">
                    検索
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShohinInfoSelect" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShohinInfoSelect" class="notice-message"></span>
        </div>
    </div>
</div>
<?= $this->AspitFood->hidden('resultCode_loadLayerShohinInfoSelect', ['id' => 'resultCode_loadLayerShohinInfoSelect', 'val' => $resultCode]); ?>
<?= $this->AspitFood->hidden('titleKey_loadLayerShohinInfoSelect', ['id' => 'titleKey_loadLayerShohinInfoSelect', 'val' => $requestData['titleKey']]); ?>
<div id="resultContainer_loadLayerShohinInfoSelect">
</div>
