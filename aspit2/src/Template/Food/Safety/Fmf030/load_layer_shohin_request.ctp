<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の商品情報登録依頼表のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $resultData
 * @var array         $requestData
 * @var string        $createDateTime
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerShohinRequest">
    <div class="flexbox-space-between">
        <div class="title-main">商品情報登録依頼表</div>
        <div>
            <div id="actionCloseLayer_loadLayerShohinRequest" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerShohinRequest" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerShohinRequest" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerShohinRequest', 'type' => 'post']); ?>
        <?php foreach ($resultData as $key => $row): ?>
            <div id="detailArea_loadLayerShohinRequest">
                <table id="criteriaTable_loadLayerShohinRequest" class="criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label">送信先</td>
                        <td>
                            <?= $this->AspitFood->textarea('address', 5, ['id' => 'address', 'class' => 'width-full', 'val' => $row['送信先']]); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">コメント</td>
                        <td>
                            <?= $this->AspitFood->textarea('comment', 5, ['id' => 'comment', 'class' => 'width-full', 'val' => $row['コメント']]); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">発信元</td>
                        <td>
                            <?= $this->AspitFood->textarea('sender', 10, ['id' => 'sender', 'class' => 'width-full', 'val' => $row['発信元']]); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <div class="flexbox-center">
                    <div class="text-button request-layer-action-button" id="actionDownloadPdf">
                        明細出力
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerShohinRequest" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="createDateTime_loadLayerShohinRequest" value="<?= h($createDateTime) ?>"/>
