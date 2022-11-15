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
 * @var array         $requestData
 * @var array         $copyTenpoList
 * @var string        $tenpoName
 * @var string        $createDateTime
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */

//POSデータセレクト項目
$posDataList = [
    '0' => '',
    '1' => '純売上',
    '2' => '総売上',
    '3' => '現金',
    '4' => 'クレジット',
    '5' => '金券',
    '6' => 'クーポン(釣銭あり)',
    '7' => 'クーポン(釣銭なし)',
    '8' => '掛売(売上日報入力の表示内容)'
];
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
        <div id="settingTargetArea_loadLayerView05" class="">
            <div class="flexbox-flex-start">
                <div id="settingTarget_loadLayerView05">
                    <?= $tenpoName ?>
                </div>
                <?php if ($settingList): ?>
                    <div id="copyButton_loadLayerView05" class="command-button text-button">複写登録</div>
                <?php endif; ?>
            </div>
        </div>
        <div id="copyTargetArea_loadLayerView05" class="display-none">
            <div class="flexbox-flex-start">
                <table id="copyFrom_loadLayerView05" class="criteria-table">
                    <tbody>
                    <tr>
                        <td class="criteria-cell-label">複写元</td>
                    </tr>
                    <tr>
                        <td><?= $tenpoName ?></td>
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
                            <?= $this->AspitFood->select('copyToTenpo_loadLayerView05', $copyTenpoList, ['class' => 'width-full']); ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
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
                <?php foreach ($settingList as $key => $row): ?>
                    <tr>
                        <td class="sub-outputCategoryCode categoryCode">
                            <?= h($row['出力カテゴリCD']) ?>
                            <input type="hidden" name="outputCategoryCode_loadLayerView05_<?= h($key) ?>"
                                   id="outputCategoryCode_loadLayerView05_<?= h($key) ?>"
                                   value="<?= h($row['出力カテゴリCD']) ?>"/>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('posData_' . h($key), $posDataList, ['id' => 'posData_' . h($key), 'class' => 'width-full', 'val' => h($row['POSデータ区分'])]); ?>
                        </td>
                        <td>
                            <div class="flexbox-space-between">
                                <div
                                    id="meisaiName_loadLayerView05_<?= h($key) ?>"
                                    class="meisaiName_loadLayerView05"
                                    data-count="<?= h($row['集計明細名称']) ? 1 : 0 ?>"><?= str_replace(',', '<br>', h($row['集計明細名称'])) ?></div>
                                <div id="loadLayerView06_<?= h($key) ?>"
                                     class="reset-criteria-button text-button loadLayerView06"
                                     data-index="<?= h($key) ?>">
                                    設定
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php
                            $displayOrderLabel = 'displayOrderText_loadLayerView05_' . h($key);
                            $displayOrderField = 'displayOrder_loadLayerView05_' . h($key);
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
                                <?= $this->AspitFood->text('displayOrder_loadLayerView05_' . h($key), 2, ['id' => 'displayOrder_loadLayerView05_' . h($key), 'class' => 'numeric-2', 'val' => h($row['表示順']) !== '99' ? h($row['表示順']) : '']); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->checkbox('delete_loadLayerView05_' . h($key), ['id' => 'delete_loadLayerView05_' . h($key), 'class' => 'delete_loadLayerView05', 'data-index' => h($key)]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php /*行追加処理でclone()元になる空テーブル*/ ?>
            <table id="subTable_loadLayerView05" class="criteria-table display-none">
                <tbody>
                <tr>
                    <td>
                        <?php if ($this->isTablet()): ?>
                            <div class="number-text output-category-code-text"></div>
                            <div class="output-category-code-text-disabled display-none"></div>
                            <input type="hidden" class="sub-outputCategoryCode output-category-code-hidden numeric-2"/>
                        <?php else: ?>
                            <?= $this->AspitFood->text('', 2, ['class' => 'sub-outputCategoryCode numeric-2']); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('', $posDataList, ['class' => 'sub-posData width-full']); ?>
                    </td>
                    <td>
                        <div class="flexbox-space-between">
                            <div id="" class="sub-meisaiName" data-count="0"></div>
                            <div id=""
                                 class="sub-loadLayerView06 reset-criteria-button text-button loadLayerView06">設定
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
                        <?= $this->AspitFood->checkbox('', ['class' => 'sub-delete delete_loadLayerView05']); ?>
                    </td>
                </tr>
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
        <input type="hidden" name="tenpoCode_loadLayerView05" id="tenpoCode_loadLayerView05"
               value="<?= h($requestData['tenpoCode']) ?>"/>
        <input type="hidden" name="tenpoName_loadLayerView05" id="tenpoName_loadLayerView05"
               value="<?= h($tenpoName) ?>"/>
        <input type="hidden" name="detailCount_loadLayerView05" id="detailCount_loadLayerView05"
               value="<?= h(count($settingList)) ?>"/>
        <input type="hidden" name="createDateTime_loadLayerView05" id="createDateTime_loadLayerView05"
               value="<?= h($createDateTime) ?>"/>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView05" value="<?= h($resultCode) ?>"/>
