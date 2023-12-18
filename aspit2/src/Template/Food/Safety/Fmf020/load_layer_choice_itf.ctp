<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」のITFコード選択レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var string        $itfCode
 * @var array         $itfCodeList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>

<div id="layerContainer_loadItfChoiceLayer">
    <div class="flexbox-space-between">
        <div class="title-main">ITFコード選択</div>
        <div>
            <div id="actionCloseLayer_loadItfChoiceLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div id="messageContainer_loadItfChoiceLayer" class="display-none">
        <div class="flexbox-center">
            <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL) : ?>
        <div id="detailArea_loadItfChoiceLayer">
            <table id="criteriaTable_loadItfChoiceLayer" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">ITFコード</td>
                    <td>
                        <?= $this->AspitFood->select('itfCode_loadItfChoiceLayer', $itfCodeList, [
                            'class' => 'width-full',
                            'value' => $itfCode,
                        ]); ?>
                    </td>
                </tr>
            </table>
            <div class="flexbox-space-between">
                <div></div>
                <div>
                    <div id="actionChoice_loadItfChoiceLayer" class="request-layer-action-button text-button">選択</div>
                </div>
                <div></div>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadItfChoiceLayer" value="<?= h($resultCode) ?>"/>
