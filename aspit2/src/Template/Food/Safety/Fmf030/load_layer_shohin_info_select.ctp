<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の商品情報選択のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerShohinInfoSelect">
    <div class="flexbox-space-between">
        <div class="title-main">レイヤのサンプル（loadLayerShohinInfoSelect）</div>
        <div>
            <div id="actionCloseLayer_loadLayerShohinInfoSelect" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShohinInfoSelect" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShohinInfoSelect" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShohinInfoSelect', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerShohinInfoSelect">
            <table id="criteriaTable_loadLayerShohinInfoSelect" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">コード</td>
                    <td>
                        <?= $this->AspitFood->text('code', 8, ['id' => 'code_loadLayerShohinInfoSelect', 'class' => 'numeric-8']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">名称</td>
                    <td>
                        <?= $this->AspitFood->text('name', 30, ['id' => 'name_loadLayerShohinInfoSelect', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">区分</td>
                    <td>
                        <?= $this->AspitFood->radio('kubun', ExistsFilter::getList(), ['class' => 'kubun', 'val' => ExistsFilter::NOT_EXISTS]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">数量
                        <input type="hidden" class="id" value="description_amount">
                    </td>
                    <td>
                        <?= $this->AspitFood->text('amount', 8, ['id' => 'amount_loadLayerShohinInfoSelect', 'class' => 'numeric-8', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">倍率</td>
                    <td>
                        <?= $this->AspitFood->text('rate', 8, ['id' => 'rate_loadLayerShohinInfoSelect', 'class' => 'numeric-8', 'val' => '1.000']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ファイル名</td>
                    <td>
                        <?= $this->AspitFood->text('fileName', 100, ['id' => 'fileName_loadLayerShohinInfoSelect', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerShohinInfoSelect">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerShohinInfoSelect" value="<?= h($resultCode) ?>"/>
