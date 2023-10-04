<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」の必須項目設定のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $categoryData
 * @var array         $requiredData
 * @var array         $conditionData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<p>MEMO:VIEW02</p>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'selectForm', 'type' => 'post']); ?>
<div id="detailArea_loadMeisaiRequired" class="gridLayout">
    <div>
        <div class="criteria-group-header">項目絞込設定</div>
        <div class="border-box">
            <table id="narrowTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目絞込</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="light-color">商品情報</td>
                </tr>
                <tr>
                    <td class="innerArea">
                        <div class="inner-border-box">
                            <div><?= $this->AspitFood->checkbox('selectAll', []); ?>全選択</div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'business_basic']); ?><span>業務用商品（基本）</span>
                            </div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'business_quality']); ?><span>業務用商品（品質）</span>
                            </div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'home_basic']); ?>
                                <span>家庭用商品（基本）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'home_quality']); ?>
                                <span>家庭用商品（品質）</span>
                            </div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'liquor_basic']); ?>
                                <span>酒類（基本）</span></div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'category_none']); ?>
                                <span>カテゴリーなし</span>
                            </div>
                            <div class="padding-checkbox"><?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'pits']); ?><span>PITS項目</span>
                            </div>
                        </div>

                        <div id="shohin_header" class="bg_blue criteria-group-header image-button" data-target="shohinGroup">
                            <span id="toggleIcons_shohinGroup"><?= $this->AspitFood->toggleIcons('shohinGroup'); ?></span>
                            <label>商品情報</label>
                        </div>
                        <div id="shohinGroup">
                            <?php foreach ($categoryData[0] as $key => $row): ?>
                                <div>
                                    <?= $this->AspitFood->checkbox('shohin_' . $key, ['class' => 'master_0 category_' . $row['categoryCode']]); ?>
                                    <span><?= h($row['name']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="itf_header" class="bg_orange criteria-group-header image-button" data-target="itfGroup">
                            <span id="toggleIcons_itfGroup"><?= $this->AspitFood->toggleIcons('itfGroup'); ?></span>
                            <label>ITF情報</label>
                        </div>
                        <div id="itfGroup">
                            <?php foreach ($categoryData[1] as $key => $row): ?>
                                <div>
                                    <?= $this->AspitFood->checkbox('ift_' . $key, ['class' => 'master_1 category_' . $row['categoryCode']]); ?>
                                    <span><?= h($row['name']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="breakdown_header" class="bg_skin criteria-group-header image-button" data-target="breakdownGroup">
                            <span id="toggleIcons_breakdownGroup"><?= $this->AspitFood->toggleIcons('breakdownGroup'); ?></span>
                            <label>内訳情報</label>
                        </div>
                        <div id="breakdownGroup">
                            <div><?= $this->AspitFood->checkbox('breakdown', ['class' => 'master_2 category_0']); ?><span>内訳情報</span></div>
                        </div>

                        <div id="attached_header" class="bg_green criteria-group-header image-button" data-target="attachedGroup">
                            <span id="toggleIcons_attachedGroup"><?= $this->AspitFood->toggleIcons('attachedGroup'); ?></span>
                            <label>画像添付ファイル情報</label>
                        </div>
                        <div id="attachedGroup">
                            <div><?= $this->AspitFood->checkbox('attached', ['class' => 'master_3 category_0']); ?><span>画像添付ファイル情報</span>
                            </div>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="criteria-group-header">項目選択</div>
        <div class="border-box">
            <div id="addAll_top" class="text-button input-button normal-color-button">全て選択</div>
            <table id="selectTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requiredData as $key => $row): ?>
                    <tr>
                        <td>
                            <?= h($row['name']) ?>
                        </td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($conditionData as $key => $row): ?>
                    <tr class="addRow <?= h($row['bg_color']) ?> <?= h($row['filter']) ?>" style="display:none;">
                        <td>
                            <?php if ($row['popup']): ?>
                                <span class="description" data-title="<?= h($row['name']) ?>" data-contents="<?= h($row['popup']) ?>">
                                    <?= h($row['name']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <div class="text-button select-button normal-color-button" data-add="<?= h($key) ?>">追加</div>
                            <span style="display:none;">済</span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
            <div id="addAll_bottom" class="text-button input-button normal-color-button">全て選択</div>
        </div>
    </div>

    <div>
        <div class="criteria-group-header">必須項目選択</div>
        <div class="border-box">
            <div id="releaseAll_top" class="text-button input-button normal-color-button">全て解除</div>
            <table id="settingTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requiredData as $key => $row): ?>
                    <tr>
                        <td>
                            <?= h($row['name']) ?>
                        </td>
                        <td class="center">必須</td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($conditionData as $key => $row): ?>
                    <tr id="select_<?= h($key) ?>" class="<?= h($row['bg_color']) ?>" style="display:none;">
                        <td>
                            <?php if ($row['popup']): ?>
                                <span class="description" data-title="<?= h($row['name']) ?>" data-contents="<?= h($row['popup']) ?>">
                                    <?= h($row['name']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <div class="text-button select-button normal-color-button" data-release="<?= h($key) ?>">解除</div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
            <div id="releaseAll_bottom" class="text-button input-button normal-color-button">全て解除</div>
        </div>
    </div>
</div>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadMeisaiRequired" value="<?= h($resultCode) ?>"/>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

