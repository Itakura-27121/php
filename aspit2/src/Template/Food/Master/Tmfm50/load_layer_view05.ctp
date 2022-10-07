<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」の出力設定登録用レイヤのCTPファイル。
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

<div id="layerContainer_loadLayerView05">
    <div class="flexbox-space-between">
        <div class="title-main">日報内訳・明細入力マスタ_営業日報出力設定(POS非連動)</div>
        <div>
            <div id="actionCloseLayer_loadLayerView05" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerView05" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerView05" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerView05', 'type' => 'post']); ?>
        <div id="settingTargetArea_loadLayerView05">
            <?php //if(初期表示): ?>
            <div id="settingTarget_loadLayerView05">
                企業基本設定
            </div>
            <div>
                <div id="copyButton_loadLayerView05" class="command-button text-button">複写登録</div>
            </div>
            <?php //else: ?>
            <table id="copyFrom_loadLayerView05" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">複写元</td>
                </tr>
                <tr>
                    <td>設定単位</td>
                </tr>
                </tbody>
            </table>
            <div id="copyArrow_loadLayerView05"> →</div>
            <table id="copyTo_loadLayerView05" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">複写先</td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->select('copyToTenpo_loadLayerView05', ['id' => 'copyToTenpo_loadLayerView05', 'class' => 'width-full']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <?php //endif; ?>
        </div>
        <div id="actionResetCriteria_loadLayerView05" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <div id="detailArea_loadLayerView05">
            <table id="criteriaTable_loadLayerView05" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">出力カテゴリ<br>コード</td>
                    <td class="criteria-cell-label">POSデータ</td>
                    <td class="criteria-cell-label">カテゴリ</td>
                    <td class="criteria-cell-label">表示順</td>
                    <td class="criteria-cell-label">削除</td>
                </tr>
                <?php //foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td id="outputCategoryCode0_loadLayerView05" class="categoryCode">
                        1
                    </td>
                    <td>
                        <?= $this->AspitFood->select('posData', ['0' => 'posData'], ['class' => 'width-full']); ?>
                    </td>
                    <td class="flexbox-space-between">
                        2明細
                        <div id="loadLayerView06" class="reset-criteria-button text-button loadLayerView06">設定</div>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder0_loadLayerView05', 2, ['id' => 'displayOrder0_loadLayerView05', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete0_loadLayerView05'); ?>
                    </td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->text('outputCategoryCode1_loadLayerView05', 2, ['id' => 'outputCategoryCode1_loadLayerView05', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('posData', ['1' => 'posData'], ['class' => 'width-full']); ?>
                    </td>
                    <td class="flexbox-space-between">
                        2明細
                        <div id="loadLayerView06" class="reset-criteria-button text-button loadLayerView06">設定</div>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('displayOrder1_loadLayerView05', 2, ['id' => 'displayOrder1_loadLayerView05', 'class' => 'numeric-2']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('delete1_loadLayerView05'); ?>
                    </td>
                </tr>
                <?php //endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div id="actionRowInsert_loadLayerView05" class="request-action-button text-button">
                    行追加
                </div>
                <div id="actionInsert_loadLayerView05" class="request-action-button text-button">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView05" value="<?= h($resultCode) ?>"/>
