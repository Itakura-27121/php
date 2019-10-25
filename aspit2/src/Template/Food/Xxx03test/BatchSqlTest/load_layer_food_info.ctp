<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultList
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerFoodInfo" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">レイヤのサンプル（loadLayerFoodInfo）</div>
        <div>
            <div id="actionCloseLayer_loadLayerFoodInfo" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerFoodInfo" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerFoodInfo" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerFoodInfo', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerFoodInfo">
        <table id="detailTable_loadLayerFoodInfo" class="detail-table">
            <thead>
            <tr>
                <td>コード</td>
                <td>名称</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($resultList as $key => $row): ?>
                <tr>
                    <td>
                        <span><?= h($row['CODE']) ?></span>
                        <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['CODE']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('name_' . $key, 30, ['class' => 'width-full', 'val' => $row['NAME']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="flexbox-flex-end">
            <div class="text-button command-important command-button" id="actionDummy_loadLayerFoodInfo">
                ダミー
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerFoodInfo" value="<?= h($resultCode) ?>"/>
