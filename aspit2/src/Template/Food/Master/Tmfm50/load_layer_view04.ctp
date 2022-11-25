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
 * @var string        $resultMessage
 * @var array         $requestData
 * @var array         $settingList
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
?>

<div id="layerContainer_loadLayerView04">
    <div class="flexbox-space-between">
        <div class="title-main">日報内訳・明細入力マスタ_明細設定（POS非連動）</div>
        <div>
            <div id="actionCloseLayer_loadLayerView04" class="layer-closer-2 layer-close-button text-button">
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
        <div id="settingTarget_loadLayerView04">
            <?= h($requestData['tenpoName']) ?> &ensp; <?= h($requestData['categoryCode']) ?>
            :<?= h($requestData['categoryName']) ?>
        </div>
        <div id="actionResetCriteria_loadLayerView04" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <div id="detailArea_loadLayerView04">
            <table id="criteriaTable_loadLayerView04" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">明細コード</td>
                    <td class="criteria-cell-label">明細名称</td>
                    <td class="criteria-cell-label">表示順</td>
                    <td class="criteria-cell-label">表示</td>
                    <td class="criteria-cell-label">削除</td>
                </tr>
                <?php foreach ($settingList as $key => $row): ?>
                    <tr>
                        <td class="sub-meisaiCode categoryCode">
                            <?= $row['明細CD'] ?>
                            <input type="hidden" name="meisaiCode_loadLayerView04_<?= h($key) ?>"
                                   id="meisaiCode_loadLayerView04_<?= h($key) ?>"
                                   value="<?= h($row['明細CD']) ?>"/>
                        </td>

                        <td>
                            <?= $this->AspitFood->text('meisaiName_loadLayerView04_' . h($key), 40, ['val' => h($row['明細名称']), 'class' => 'categoryName']); ?>
                        </td>
                        <td>
                            <?php
                            $displayOrderLabel = 'displayOrderText_loadLayerView04_' . h($key);
                            $displayOrderField = 'displayOrder_loadLayerView04_' . h($key);
                            ?>
                            <?php if ($this->isTablet()): ?>
                                <div id="<?= $displayOrderLabel ?>"
                                     class="number-text display-order-text"><?= h($row['表示順']) !== '99' ? h($row['表示順']) : '' ?></div>
                                <div id="<?= $displayOrderLabel ?>_disabled"
                                     class="display-order-text display-none"></div>
                                <input type="hidden" name="<?= $displayOrderField ?>"
                                       id="<?= $displayOrderField ?>"
                                       class="display-order-hidden numeric-2"
                                       value="<?= h($row['表示順']) ?>"
                                       data-hidden="<?= $displayOrderLabel ?>"/>
                            <?php else: ?>
                                <?= $this->AspitFood->text('displayOrder_loadLayerView04_' . h($key), 2, ['id' => 'displayOrder_loadLayerView04_' . h($key), 'val' => h($row['表示順']) !== '99' ? h($row['表示順']) : '', 'class' => 'numeric-2']); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->checkbox('displayControl_loadLayerView04_' . h($key), ['id' => 'displayControl_loadLayerView04_' . h($key), 'checked' => h($row['画面表示可否']) === '1' ? 'checked' : '']); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->checkbox('delete_loadLayerView04_' . h($key), ['id' => 'delete_loadLayerView04_' . h($key), 'class' => 'delete_loadLayerView04', 'data-index' => h($key)]); ?>
                        </td>
                        <td id="index_loadLayerView04_"<?= h($key) ?> class="display-none"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php /*行追加処理でclone()元になる空テーブル*/ ?>
            <table id="subTable_loadLayerView04" class="criteria-table display-none">
                <tbody>
                <tr>
                    <td>
                        <?php if ($this->isTablet()): ?>
                            <div class="number-text meisai-code-text"></div>
                            <div class="meisai-code-text-disabled display-none"></div>
                            <input type="hidden" class="sub-meisaiCode meisai-code-hidden numeric-4"/>
                        <?php else: ?>
                            <?= $this->AspitFood->text('', 4, ['class' => 'sub-meisaiCode numeric-4 categoryCode']); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('', 40, ['class' => 'sub-meisaiName categoryName']); ?>
                    </td>
                    <td>
                        <?php if ($this->isTablet()): ?>
                            <div class="number-text display-order-text"></div>
                            <div class="display-order-text-disabled display-none"></div>
                            <input type="hidden" class="display-order-hidden numeric-2"/>
                        <?php else: ?>
                            <?= $this->AspitFood->text('', 2, ['class' => 'sub-displayOrder numeric-2']); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('', ['class' => 'sub-displayControl', 'checked' => 'checked']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->checkbox('', ['class' => 'sub-delete delete_loadLayerView04']); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-space-between">
                <div id="actionRowInsert_loadLayerView04" class="request-action-button text-button">
                    行追加
                </div>
                <div id="actionInsert_loadLayerView04" class="request-action-button text-button">
                    一時保存
                </div>
            </div>
        </div>
        <input type="hidden" name="createDateTime" id="createDateTime_loadLayerView04"
               value="<?= h($requestData['createDateTime']) ?>"/>
        <input type="hidden" name="tenpoCode_loadLayerView04" id="tenpoCode_loadLayerView04"
               value="<?= h($requestData['tenpoCode']) ?>"/>
        <input type="hidden" name="tenpoName_loadLayerView04" id="tenpoName_loadLayerView04"
               value="<?= h($requestData['tenpoName']) ?>"/>
        <input type="hidden" name="categoryCode_loadLayerView04" id="categoryCode_loadLayerView04"
               value="<?= h($requestData['categoryCode']) ?>"/>
        <input type="hidden" name="categoryName_loadLayerView04" id="categoryName_loadLayerView04"
               value="<?= h($requestData['categoryName']) ?>"/>
        <input type="hidden" name="index_loadLayerView04" id="index_loadLayerView04"
               value="<?= h($requestData['index']) ?>"/>
        <input type="hidden" name="detailCount_loadLayerView04" id="detailCount_loadLayerView04"
               value="<?= h(count($settingList)) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView04" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultMessage_loadLayerView04" value="<?= h($resultMessage) ?>"/>

