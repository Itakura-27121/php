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
 * @version  Rev 25.11.6  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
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
    <div id="messageContainer_loadRejectLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadRejectLayer" class="notice-message"></span>
        </div>
    </div>
    <div id="detailArea_loadRejectLayer">
        <div class="flexbox-center">
            <span>※却下理由は全角1000文字以内で入力してください</span>
        </div>
        <table id="criteriaTable_loadRejectLayer" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    却下理由
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <?= $this->AspitFood->textarea('rejectReason', 10,
                        ['id' => 'rejectReason_loadRejectLayer', 'class' => 'width-full', 'maxlength' => 2000]); ?>
                </td>
            </tr>
        </table>
    </div>
    <div class="flexbox-space-between">
        <div></div>
        <div>
            <div id="actionReject_loadRejectLayer" class="request-layer-action-button text-button">却下</div>
        </div>
        <div></div>
    </div>
</div>
<input type="hidden" id="resultCode_loadRejectLayer" value="<?= h($resultCode) ?>"/>
