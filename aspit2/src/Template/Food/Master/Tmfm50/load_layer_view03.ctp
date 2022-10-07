<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」の入力設定登録用レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerView03">
    <div class="flexbox-space-between">
        <div class="title-main">日報内訳・明細入力マスタ_入力カテゴリ設定(POS非連動)</div>
        <div>
            <div id="actionCloseLayer_loadLayerView03" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerView03" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerView03" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerView03', 'type' => 'post']); ?>
        <div id="settingTargetArea_loadLayerView03">
            <?php //if(初期表示): ?>
            <div id="settingTarget_loadLayerView03">
                企業基本設定
            </div>
            <div id="copyButton_loadLayerView03" class="command-button text-button">複写登録</div>
            <?php //else: ?>
            <table id="copyFrom_loadLayerView03" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">複写元</td>
                </tr>
                <tr>
                    <td>設定単位</td>
                </tr>
                </tbody>
            </table>
            <div id="copyArrow_loadLayerView03"> →</div>
            <table id="copyTo_loadLayerView03" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">複写先</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->select('copyToTenpo_loadLayerView03', ['id' => 'copyToTenpo_loadLayerView03', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <?php //endif; ?>
        </div>
        <div id="actionResetCriteria_loadLayerView03" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <div id="detailArea_loadLayerView03">
            <table id="criteriaTable_loadLayerView03" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">カテゴリコード</td>
                    <td class="criteria-cell-label">カテゴリ名称</td>
                    <td class="criteria-cell-label">明細種類</td>
                    <td class="criteria-cell-label">入力項目</td>
                    <td class="criteria-cell-label">表示順</td>
                    <td class="criteria-cell-label">表示制御</td>
                    <td class="criteria-cell-label">削除</td>
                </tr>
                <?php //foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td id="categoryCode0_loadLayerView03" class="categoryCode">
                        1
                    </td>
                    <td>
                        <?= $this->AspitFood->text('categoryName0_loadLayerView03', 20, ['id' => 'categoryName0_loadLayerView03', 'class' => 'width-full']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('meisaiType0', ['0' => 'meisaiType'], ['class' => 'width-full']); ?>
                    </td>
                    <td id="displayItem0_loadLayerView03">
                        <?= $this->AspitFood->checkbox('displayItemName'); ?>名称
                        <?= $this->AspitFood->checkbox('displayItemCount'); ?>件数
                        <?= $this->AspitFood->checkbox('displayItemPrice'); ?>金額
                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder0_loadLayerView03', 2, ['id' => 'displayOrder0_loadLayerView03', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('displayControl0_loadLayerView03'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete0_loadLayerView03'); ?>
                    </td>
                </tr>
                <tr>
                    <td id="categoryCode1_loadLayerView03" class="categoryCode">
                        2
                    </td>
                    <td>
                        <?= $this->AspitFood->text('categoryName1_loadLayerView03', 20, ['id' => 'categoryName1_loadLayerView03', 'class' => 'width-full']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('meisaiType1', ['1' => 'meisaiType'], ['class' => 'width-full']); ?>
                    </td>
                    <td id="displayItem1_loadLayerView03">

                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder1_loadLayerView03', 2, ['id' => 'displayOrder1_loadLayerView03', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('displayControl1_loadLayerView03'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete1_loadLayerView03'); ?>
                    </td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('categoryCode2_loadLayerView03', 2, ['id' => 'categoryCode2_loadLayerView03', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('categoryName2_loadLayerView03', 20, ['id' => 'categoryName2_loadLayerView03', 'class' => 'width-full']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('meisaiType2', ['1' => 'meisaiType'], ['class' => 'width-full']); ?>
                    </td>
                    <td id="displayItem2_loadLayerView03"  class="flexbox-space-between">
                        2明細
                        <div id="loadLayerView04" class="reset-criteria-button text-button loadLayerView04">設定</div>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder2_loadLayerView03', 2, ['id' => 'displayOrder2_loadLayerView03', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('displayControl2_loadLayerView03'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete2_loadLayerView03'); ?>
                    </td>
                </tr>
                <?php //endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div id="actionRowInsert_loadLayerView03" class="request-action-button text-button">
                    行追加
                </div>
                <div id="actionInsert_loadLayerView03" class="request-action-button text-button">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView03" value="<?= h($resultCode) ?>"/>
