<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の規格書出力レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $templateList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>

<div id="layerContainer_loadOutputLayer">
    <div class="flexbox-space-between">
        <div class="title-main">規格書出力</div>
        <div>
            <div id="actionCloseLayer_loadOutputLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div id="messageContainer_loadOutputLayer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadOutputLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL) : ?>
        <div id="detailArea_loadOutputLayer">
            <table id="criteriaTable_loadOutputLayer" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">テンプレート</td>
                    <td><?= $this->AspitFood->select('templateId', $templateList, ['class' => 'width-full']); ?></td>
                </tr>
            </table>
        </div>
        <div class="flexbox-flex-end">
            <div>
                <div id="actionOutput_loadOutputLayer" class="normal-button text-button base-color-button">帳票出力</div>
            </div>
        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadOutputLayer" value="<?= h($resultCode) ?>"/>
