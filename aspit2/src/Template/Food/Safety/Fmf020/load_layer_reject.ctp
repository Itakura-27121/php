<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の却下レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>

<div id="layerContainer_loadRejectLayer">
    <div class="flexbox-space-between">
        <div class="title-main">却下理由入力</div>
        <div>
            <div id="actionCloseLayer_loadRejectLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div id="detailArea_loadRejectLayer">
        <table id="rejectTable_loadRejectLayer" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    却下理由
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <?php //TODO 最大文字数 ?>
                    <?= $this->AspitFood->text('rejectReason', 255,
                        ['id' => 'rejectReason_loadRejectLayer', 'class' => 'width-full']); ?>
                </td>
            </tr>
        </table>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionReject_loadRejectLayer" class="text-button">却下</div>
        </div>
    </div>
</div>
<input type="hidden" id="resultCode_loadRejectLayer" value="<?= h($resultCode) ?>"/>
