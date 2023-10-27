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
 * @var array         $searchConditionList
 * @var int           $pageLimit
 * @var int           $recodeNo
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） 新規作成 by 森口
 */
?>

<div id="layerContainer_loadLayerDescription">
    <div class="flexbox-space-between">
        <div class="title-main">「名称(サンプル用)」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        LIKE検索用の名称を指定します
    </div>
</div>
<input type="hidden" id="resultCode_loadLayerDescription" value="<?= h($resultCode) ?>"/>
