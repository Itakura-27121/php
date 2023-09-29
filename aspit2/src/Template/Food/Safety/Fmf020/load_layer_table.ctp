<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の表入力レイヤ（合計無し）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $tableDataList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>

<div id="layerContainer_loadTableLayer">
    <div class="flexbox-space-between">
        <div class="title-main"></div>
        <div>
            <div id="actionCloseLayer_loadTableLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadTableLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadTableLayer" class="notice-message"></span>
        </div>
    </div>
    <div id="detailArea_loadTableLayer">
        <table id="downloadTable_loadTableLayer" class="detail-table">
            <thead>
            <tr>
                <td class="">番号</td>
                <td class="">使用資材</td>
                <td class="">使用資材（部位名）</td>
                <td class="">削除</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tableDataList as $item): ?>
                <?php //TODO: 未実装 ?>
                <tr>
                    <td class=""><?= h($item['番号']) ?></td>
                    <td class=""><?= h($item['使用資材']) ?></td>
                    <td class=""><?= h($item['使用資材（部位名）']) ?></td>
                    <td class="">
                        <div class="normal-button text-button base-color-button">行削除</div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<input type="hidden" id="resultCode_loadTableLayer" value="<?= h($resultCode) ?>"/>
