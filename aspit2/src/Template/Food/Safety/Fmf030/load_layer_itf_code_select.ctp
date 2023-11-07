<?php
//インポート
use App\View\AspitFoodView;

/**
 * ITFｺｰﾄﾞ選択のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $itfName
 * @var array         $itfCode
 * @var string        $key
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
?>

<div id="layerContainer_loadLayerItfCodeSelect">
    <div class="flexbox-space-between">
        <div class="title-main">ITFコード選択</div>
        <div>
            <div id="actionCloseLayer_loadLayerItfCodeSelect" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerItfCodeSelect', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerItfCodeSelect">
            <table id="criteriaTable_loadLayerItfCodeSelect" class="criteria-table">
                <tbody>
                <td class="criteria-cell-label">
                    <label for="itfCode">ITFコード</label>
                </td>
                <td>
                    <select name="itfCode_loadLayerItfCodeSelect" class="width-full">
                        <?php for ($i = 0; $i < count($itfCode); $i++): ?>
                            <option value="<?= h($itfCode[$i]) ?>">
                                <?= h($itfCode[$i]) ?> (<?= h($itfName[$i]) ?>)
                            </option>
                        <?php endfor; ?>
                    </select>
                </td>
                </tbody>
                <?= $this->AspitFood->hidden('key_loadLayerItfCodeSelect', ['val' => $key]); ?>
            </table>
            <div class="text-button request-layer-action-button" id="actionInsert_loadLayerItfCodeSelect">
                選択
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerItfCodeSelect" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerItfCodeSelect" class="notice-message"></span>
        </div>
    </div>
</div>
<?= $this->AspitFood->hidden('resultCode_loadLayerItfCodeSelect', ['id' => 'resultCode_loadLayerItfCodeSelect', 'val' => $resultCode]); ?>
<div id="resultContainer_loadLayerItfCodeSelect">
</div>
