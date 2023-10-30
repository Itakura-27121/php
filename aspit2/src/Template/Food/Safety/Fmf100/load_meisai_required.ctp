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
 * @var array         $alwaysListData
 * @var array         $shohinListData
 * @var array         $setListData
 * @var string        $caution
 * @var string        $label
 * @var string        $createDateTime
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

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
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'business_basic']); ?>
                                <span>業務用商品（基本）</span>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'business_quality']); ?>
                                <span>業務用商品（品質）</span>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'home_basic']); ?>
                                <span>家庭用商品（基本）</span>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'home_quality']); ?>
                                <span>家庭用商品（品質）</span>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'liquor_basic']); ?>
                                <span>酒類（基本）</span>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'category_none']); ?>
                                <span>カテゴリーなし</span>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['value' => 'pits']); ?>
                                <span>PITS項目</span>
                            </div>
                        </div>

                        <div id="shohin_header" class="bg_color_0 criteria-group-header image-button" data-target="shohinGroup">
                            <span id="toggleIcons_shohinGroup"><?= $this->AspitFood->toggleIcons('shohinGroup'); ?></span>
                            <label>商品情報</label>
                        </div>
                        <div id="shohinGroup">
                            <?php foreach ($categoryData[0] as $key => $row): ?>
                                <div>
                                    <?= $this->AspitFood->checkbox('shohin_' . $key, ['class' => 'master_0 category_' . $row['ｶﾃｺﾞﾘｰCD']]); ?>
                                    <span><?= h($row['ｶﾃｺﾞﾘｰ名称']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="itf_header" class="bg_color_1 criteria-group-header image-button" data-target="itfGroup">
                            <span id="toggleIcons_itfGroup"><?= $this->AspitFood->toggleIcons('itfGroup'); ?></span>
                            <label>ITF情報</label>
                        </div>
                        <div id="itfGroup">
                            <?php foreach ($categoryData[1] as $key => $row): ?>
                                <div>
                                    <?= $this->AspitFood->checkbox('ift_' . $key, ['class' => 'master_1 category_' . $row['ｶﾃｺﾞﾘｰCD']]); ?>
                                    <span><?= h($row['ｶﾃｺﾞﾘｰ名称']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="breakdown_header" class="bg_color_2 criteria-group-header image-button" data-target="breakdownGroup">
                            <span id="toggleIcons_breakdownGroup"><?= $this->AspitFood->toggleIcons('breakdownGroup'); ?></span>
                            <label>内訳情報</label>
                        </div>
                        <div id="breakdownGroup">
                            <div><?= $this->AspitFood->checkbox('breakdown', ['class' => 'master_2 category_0']); ?><span>内訳情報</span></div>
                        </div>

                        <div id="attached_header" class="bg_color_3 criteria-group-header image-button" data-target="attachedGroup">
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
            <div class="caution-alert"><?= h($caution) ?></div>
            <div class="right-block">
                <div id="addAll_top" class="text-button input-button normal-color-button">全て追加</div>
            </div>
            <table id="selectTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alwaysListData as $key => $row): ?>
                    <tr>
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                <?= h($row['表示用項目名']) ?>
                                <input type="hidden" class="id" value="description_items">
                            </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($shohinListData as $key => $row): ?>
                    <tr class="addRow bg_color_<?= h($row['ﾏｽﾀ識別CD']); ?> <?= h($row['フィルター']) ?>"
                        style="display:none;">
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <div class="text-button select-button normal-color-button"
                                 data-add="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">追加
                            </div>
                            <span style="display:none;">済</span>
                            <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                            <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
            <div class="right-block">
                <div id="addAll_bottom" class="text-button input-button normal-color-button">全て追加</div>
            </div>
        </div>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'setForm', 'type' => 'post']); ?>
    <?= $this->AspitFood->hidden('createDateTime', ['value' => $createDateTime]); ?>
    <div>
        <div class="criteria-group-header"><?= h($label) ?></div>
        <div class="border-box">
            <div class="right-block">
                <div id="releaseAll_top" class="text-button input-button normal-color-button">全て解除</div>
            </div>
            <table id="setTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alwaysListData as $key => $row): ?>
                    <tr>
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">必須</td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($setListData as $key => $row): ?>
                    <tr class="bg_color_<?= h($row['ﾏｽﾀ識別CD']); ?>">
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <div class="text-button select-button normal-color-button"
                                 data-release="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">解除
                            </div>
                            <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                            <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
            <div class="right-block">
                <div id="releaseAll_bottom" class="text-button input-button normal-color-button">全て解除</div>
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
</div>

<div id="detailArea_loadMeisaiRequired_tenpo" class="display-none">
    <div>
        <div class="criteria-group-header"><?= h($label) ?></div>
        <div class="border-box">
            <table id="setTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alwaysListData as $key => $row): ?>
                    <tr>
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">必須</td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($setListData as $key => $row): ?>
                    <tr class="bg_color_<?= h($row['ﾏｽﾀ識別CD']); ?>">
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="description_items">
                                </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                            <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </div>

</div>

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

