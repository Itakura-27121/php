<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の請求項目詳細レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerSeikyuDetail">
    <div class="flexbox-space-between">
        <div class="title-main">レイヤのサンプル（loadLayerSeikyuDetail）</div>
        <div>
            <div id="actionCloseLayer_loadLayerSeikyuDetail" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerSeikyuDetail" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerSeikyuDetail" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerSeikyuDetail', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerSeikyuDetail">
            <table id="criteriaTable_loadLayerSeikyuDetail" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">コード</td>
                    <td>
                        <?= $this->AspitFood->text('code', 8, ['id' => 'code_loadLayerSeikyuDetail', 'class' => 'numeric-8']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">名称</td>
                    <td>
                        <?= $this->AspitFood->text('name', 30, ['id' => 'name_loadLayerSeikyuDetail', 'class' => 'width-full']); ?>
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
                        <?= $this->AspitFood->text('amount', 8, ['id' => 'amount_loadLayerSeikyuDetail', 'class' => 'numeric-8', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">倍率</td>
                    <td>
                        <?= $this->AspitFood->text('rate', 8, ['id' => 'rate_loadLayerSeikyuDetail', 'class' => 'numeric-8', 'val' => '1.000']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ファイル名</td>
                    <td>
                        <?= $this->AspitFood->text('fileName', 100, ['id' => 'fileName_loadLayerSeikyuDetail', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerSeikyuDetail">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSeikyuDetail" value="<?= h($resultCode) ?>"/>
