<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ参照可能店舗設定」の店舗設定レイヤーのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerTenpoSetting">
    <div class="flexbox-space-between">
        <div class="title-main">レイヤのサンプル（loadLayerTenpoSetting）</div>
        <div>
            <div id="actionCloseLayer_loadLayerTenpoSetting" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerTenpoSetting" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerTenpoSetting" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerTenpoSetting', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerTenpoSetting">
            <table id="criteriaTable_loadLayerTenpoSetting" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">コード</td>
                    <td>
                        <?= $this->AspitFood->text('code', 8, ['id' => 'code_loadLayerTenpoSetting', 'class' => 'numeric-8']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">名称</td>
                    <td>
                        <?= $this->AspitFood->text('name', 30, ['id' => 'name_loadLayerTenpoSetting', 'class' => 'width-full']); ?>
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
                        <?= $this->AspitFood->text('amount', 8, ['id' => 'amount_loadLayerTenpoSetting', 'class' => 'numeric-8', 'val' => '0']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">倍率</td>
                    <td>
                        <?= $this->AspitFood->text('rate', 8, ['id' => 'rate_loadLayerTenpoSetting', 'class' => 'numeric-8', 'val' => '1.000']); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ファイル名</td>
                    <td>
                        <?= $this->AspitFood->text('fileName', 100, ['id' => 'fileName_loadLayerTenpoSetting', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerTenpoSetting">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerTenpoSetting" value="<?= h($resultCode) ?>"/>
