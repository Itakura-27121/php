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
 * @var string        $resultMessage
 * @var array         $settingList
 * @var array         $requestData
 * @var array         $copyTenpoList
 * @var string        $tenpoName
 * @var string        $createDateTime
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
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

        <div id="settingTargetArea_loadLayerView03" class="">
            <div class="flexbox-flex-start">
                <div id="settingTarget_loadLayerView03">
                    <?= $tenpoName ?>
                </div>
                <?php if ($settingList): ?>
                    <div id="copyButton_loadLayerView03" class="command-button text-button">複写登録</div>
                <?php endif; ?>
            </div>
        </div>
        <div id="copyTargetArea_loadLayerView03" class="display-none">
            <div class="flexbox-flex-start">
                <table id="copyFrom_loadLayerView03" class="criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label">複写元</td>
                    </tr>
                    <tr>
                        <td><?= $tenpoName ?></td>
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
                            <?= $this->AspitFood->select('copyToTenpo_loadLayerView03', $copyTenpoList, ['class' => 'width-full']); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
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
                <?php foreach ($settingList as $key => $row): ?>
                    <tr>
                        <td class="sub-categoryCode categoryCode">
                            <?= h($row['カテゴリCD']) ?>
                            <input type="hidden" name="categoryCode_loadLayerView03_<?= h($key) ?>"
                                   id="categoryCode_loadLayerView03_<?= h($key) ?>" value="<?= h($row['カテゴリCD']) ?>"/>
                        </td>
                        <td>
                            <?= $this->AspitFood->text('categoryName_loadLayerView03_' . h($key), 40, ['id' => 'categoryName_loadLayerView03_' . h($key), 'class' => 'width-full', 'val' => h($row['カテゴリ名称'])]); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('meisaiType_' . h($key), ['0' => '明細行追加', '1' => '小口明細', '2' => '事前明細項目設定'], ['class' => 'width-full meisaiType_loadLayerView03', 'val' => h($row['明細種区分']), 'data-index' => h($key)]); ?>
                        </td>
                        <td>
                            <div id="displayItem0_loadLayerView03_<?= h($key) ?>"
                                 class="displayItem_<?= h($key) ?> <?= h($row['明細種区分']) === '0' ? '' : 'display-none' ?>">
                                <?= $this->AspitFood->checkbox('displayItemName_' . h($key), ['id' => 'displayItemName_' . h($key), 'checked' => h($row['名称入力可否']) === '1' ? 'checked' : '']); ?>
                                名称
                                <?= $this->AspitFood->checkbox('displayItemCount_' . h($key), ['id' => 'displayItemCount_' . h($key), 'checked' => $row['件数入力可否'] === '1' ? 'checked' : '']); ?>
                                件数
                                <?= $this->AspitFood->checkbox('displayItemPrice_' . h($key), ['id' => 'displayItemPrice_' . h($key), 'checked' => $row['金額入力可否'] === '1' ? 'checked' : '']); ?>
                                金額
                            </div>
                            <div id="displayItem1_loadLayerView03_<?= h($key) ?>"
                                 class="displayItem_<?= h($key) ?> <?= h($row['明細種区分']) === '1' ? '' : 'display-none' ?>"></div>
                            <div id="displayItem2_loadLayerView03_<?= h($key) ?>"
                                 class="displayItem_<?= h($key) ?> <?= h($row['明細種区分']) === '2' ? '' : 'display-none' ?>">
                                <div class="flexbox-space-between">
                                    <div
                                        id="meisaiCount_<?= h($key) ?>"><?= $row['明細数'] > 0 ? h($row['明細数']) . "明細" : "" ?></div>
                                    <div id="loadLayerView04_<?= h($key) ?>"
                                         class="reset-criteria-button text-button loadLayerView04"
                                         data-tenpo-code="<?= h($requestData['tenpoCode']) ?>"
                                         data-tenpo-name="<?= h($tenpoName) ?>"
                                         data-index="<?= h($key) ?>"
                                         data-create-date-time="<?= h($createDateTime) ?>"
                                    >設定
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php
                            $displayOrderLabel = 'displayOrderText_loadLayerView03_' . h($key);
                            $displayOrderField = 'displayOrder_loadLayerView03_' . h($key);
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
                                <?= $this->AspitFood->text($displayOrderField, 2, ['id' => $displayOrderField, 'class' => 'numeric-2', 'val' => h($row['表示順']) !== '99' ? h($row['表示順']) : '']); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->checkbox('displayControl_loadLayerView03_' . h($key), ['id' => 'displayControl_loadLayerView03_' . h($key), 'checked' => h($row['画面表示可否']) === '1' ? 'checked' : '']); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->checkbox('delete_loadLayerView03_' . h($key), ['id' => 'delete_loadLayerView03_' . h($key), 'class' => 'delete_loadLayerView03', 'data-index' => h($key), 'data-category-code' => h($row['カテゴリCD'])]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php /*行追加処理でclone()元になる空テーブル*/ ?>
            <table id="subTable_loadLayerView03" class="criteria-table display-none">
                <tbody>
                <tr>
                    <td>
                        <?php if ($this->isTablet()): ?>
                            <div class="number-text category-code-text"></div>
                            <div class="category-code-text-disabled display-none"></div>
                            <input type="hidden" class="sub-categoryCode category-code-hidden numeric-4"/>
                        <?php else: ?>
                            <?= $this->AspitFood->text('', 4, ['class' => 'sub-categoryCode categoryCode numeric-4']); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('', 40, ['class' => 'sub-categoryName width-full']); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('', ['0' => '明細行追加', '1' => '小口明細', '2' => '事前明細項目設定'], ['class' => 'sub-meisaiType width-full meisaiType_loadLayerView03']); ?>
                    </td>
                    <td>
                        <div id="" class="sub-displayItem0">
                            <?= $this->AspitFood->checkbox('', ['class' => 'sub-displayItemName', 'checked' => 'checked']); ?>
                            名称
                            <?= $this->AspitFood->checkbox('', ['class' => 'sub-displayItemCount', 'checked' => 'checked']); ?>
                            件数
                            <?= $this->AspitFood->checkbox('', ['class' => 'sub-displayItemPrice', 'checked' => 'checked']); ?>
                            金額
                        </div>
                        <div id=""
                             class="sub-displayItem1 display-none"></div>
                        <div id=""
                             class="sub-displayItem2 display-none">
                            <div class="flexbox-space-between">
                                <div id="" class="sub-meisaiCount"></div>
                                <div id=""
                                     class="sub-loadLayerView04 reset-criteria-button text-button loadLayerView04">設定
                                </div>
                            </div>
                        </div>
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
                        <?= $this->AspitFood->checkbox('', ['class' => 'sub-delete delete_loadLayerView03']); ?>
                    </td>
                </tr>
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
        <input type="hidden" name="tenpoCode_loadLayerView03" id="tenpoCode_loadLayerView03"
               value="<?= h($requestData['tenpoCode']) ?>"/>
        <input type="hidden" name="tenpoName_loadLayerView03" id="tenpoName_loadLayerView03"
               value="<?= h($tenpoName) ?>"/>
        <input type="hidden" name="preDetailCount" id="preDetailCount_loadLayerView03"
               value="<?= h(count($settingList)) ?>"/>
        <input type="hidden" name="detailCount_loadLayerView03" id="detailCount_loadLayerView03"
               value="<?= h(count($settingList)) ?>"/>
        <input type="hidden" name="createDateTime_loadLayerView03" id="createDateTime_loadLayerView03"
               value="<?= h($createDateTime) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView03" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="resultMessage_loadLayerView03" value="<?= h($resultMessage) ?>"/>
