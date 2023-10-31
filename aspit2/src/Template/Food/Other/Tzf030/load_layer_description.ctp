<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「内部設定画面」の項目説明のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $itemDescription
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） 新規作成 by 森口
 */
?>

<div id="layerContainer_loadLayerDescription">
    <div id="mainContainer_loadLayerDescription">
        <div class="flexbox-space-between">
            <div class="title-main">「<?= h($itemDescription['項目名']) ?>」の説明</div>
            <div>
                <div id="actionCloseLayer_loadLayerDescription" class="layer-closer-2 layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            <?= str_replace("\n", '<br>', h($itemDescription['内部設定方法'])) ?>
            <span id="messageText_loadLayerDescription" class="notice-message display-none"></span>
        </div>
    </div>
</div>
</div>
<input type="hidden" id="resultCode_loadLayerDescription" value="<?= h($resultCode) ?>"/>
