<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」の事前明細項目登録用レイヤのCTPファイル。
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

<div id="layerContainer_loadLayerView04">
    <div class="flexbox-space-between">
        <div class="title-main">日報内訳・明細入力マスタ_明細設定（POS非連動）</div>
        <div>
            <div id="actionCloseLayer_loadLayerView04" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerView04" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerView04" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerView04', 'type' => 'post']); ?>
        <div class="settingTarget">
            企業基本設定 3:入金
        </div>
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <div id="detailArea_loadLayerView04">
            <table id="criteriaTable_loadLayerView04" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">明細コード</td>
                    <td class="criteria-cell-label">明細名称</td>
                    <td class="criteria-cell-label">表示順</td>
                    <td class="criteria-cell-label">表示制御</td>
                    <td class="criteria-cell-label">削除</td>
                </tr>
                <?php //foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td id="meisaiCode0_loadLayerView04" class="categoryCode">
                        1
                    </td>
                    <td>
                        <?= $this->AspitFood->text('meisaiName0_loadLayerView04', 20, ['id' => 'meisaiName0_loadLayerView04', 'class' => 'width-full']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder0_loadLayerView04', 2, ['id' => 'displayOrder0_loadLayerView04', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('displayControl0_loadLayerView04'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete0_loadLayerView04'); ?>
                    </td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('meisaiCode1_loadLayerView04', 2, ['id' => 'meisaiCode1_loadLayerView04', 'class' => 'numeric-2 categoryCode']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('meisaiName1_loadLayerView04', 20, ['id' => 'meisaiName1_loadLayerView04', 'class' => 'width-full']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder1_loadLayerView04', 2, ['id' => 'displayOrder1_loadLayerView04', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('displayControl1_loadLayerView04'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete1_loadLayerView04'); ?>
                    </td>
                </tr>
                <?php //endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div id="actionRowInsert_loadLayerView04" class="request-action-button text-button actionRowInsert">
                    行追加
                </div>
                <div id="actionInsert_loadLayerView04" class="request-action-button text-button actionInsert">
                    一時保存
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView04" value="<?= h($resultCode) ?>"/>
