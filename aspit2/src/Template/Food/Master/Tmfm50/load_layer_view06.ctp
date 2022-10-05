<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」のカテゴリ集計設定登録用レイヤのCTPファイル。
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

<div id="layerContainer_loadLayerView06">
    <div class="flexbox-space-between">
        <div class="title-main">日報内訳・明細入力_営業日報出力<br>-カテゴリ集計設定（POS非連動）</div>
        <div>
            <div id="actionCloseLayer_loadLayerView06" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerView06" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerView06" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerView06', 'type' => 'post']); ?>
        <div id="settingTarget_loadLayerView06">
            企業基本設定 出力カテゴリコード:4
        </div>
        <div id="detailArea_loadLayerView06">
            <table id="criteriaTable0_loadLayerView06" class="criteria-table criteriaTable_loadLayerView06">
                <tbody>
                <tr>
                    <td id="meisaiCode0_loadLayerView06" class="criteria-cell-label categoryCode">明細1</td>
                    <td colspan="2">
                        <div class="flexbox-space-between">
                            <?= $this->AspitFood->text('meisaiName0_loadLayerView06', 20, ['id' => 'meisaiName0_loadLayerView06', 'class' => 'meisaiName_loadLayerView06']); ?>
                            <label>削除<?= $this->AspitFood->checkbox('delete0_loadLayerView06'); ?></label>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定</td>
                    <td class="criteria-cell-label">カテゴリコード</td>
                    <td class="criteria-cell-label">カテゴリ名称</td>
                </tr>
                <?php //foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td>
                        <?= $this->AspitFood->checkbox('setting_loadLayerView06'); ?>
                    </td>
                    <td id="categoryCode0_0_loadLayerView06" class="categoryCode">
                        1
                    </td>
                    <td id="categoryName0_0_loadLayerView06" class="categoryName_loadLayerView06">
                        JCB
                    </td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->checkbox('setting_loadLayerView06'); ?>
                    </td>
                    <td id="categoryCode0_1_loadLayerView06" class="categoryCode">
                        2
                    </td>
                    <td id="categoryName0_1_loadLayerView06" class="categoryName_loadLayerView06">
                        小口明細
                    </td>
                </tr>
                <?php //endforeach; ?>
                </tbody>
            </table>
            <table id="criteriaTable1_loadLayerView06" class="criteria-table criteriaTable_loadLayerView06">
                <tbody>
                <tr>
                    <td id="meisaiCode1_loadLayerView06" class="criteria-cell-label categoryCode">明細2</td>
                    <td colspan="2">
                        <div class="flexbox-space-between">
                            <?= $this->AspitFood->text('meisaiName1_loadLayerView06', 20, ['id' => 'meisaiName1_loadLayerView06', 'class' => 'meisaiName_loadLayerView06']); ?>
                            <label>削除<?= $this->AspitFood->checkbox('delete1_loadLayerView06'); ?></label>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定</td>
                    <td class="criteria-cell-label">カテゴリコード</td>
                    <td class="criteria-cell-label">カテゴリ名称</td>
                </tr>
                <?php //foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td>
                        <?= $this->AspitFood->checkbox('setting_loadLayerView06'); ?>
                    </td>
                    <td id="categoryCode1_0_loadLayerView06" class="categoryCode">
                        1
                    </td>
                    <td id="categoryName1_0_loadLayerView06" class="categoryName_loadLayerView06">
                        JCB
                    </td>
                </tr>
                <tr>
                    <td>
                        <?= $this->AspitFood->checkbox('setting_loadLayerView06'); ?>
                    </td>
                    <td id="categoryCodecategoryCode1_1_loadLayerView06" class="categoryCode">
                        2
                    </td>
                    <td id="categoryName1_1_loadLayerView06" class="categoryName_loadLayerView06">
                        小口明細
                    </td>
                </tr>
                <?php //endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div id="actionGroupInsert_loadLayerView06" class="request-action-button text-button">
                    出力明細追加
                </div>
                <div id="actionInsert_loadLayerView06" class="request-action-button text-button actionInsert">
                    一時保存
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView06" value="<?= h($resultCode) ?>"/>
