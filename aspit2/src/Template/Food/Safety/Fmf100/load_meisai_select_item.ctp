<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のDL/ULパターン項目選択のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $categoryData
 * @var array         $alwaysListData
 * @var array         $shohinListData
 * @var array         $shokuzaiListData
 * @var array         $setListData
 * @var array         $defaultData
 * @var string        $createDateTime
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 25.1.20  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） ※アレルゲン対応 by 川村
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 */
?>

<div class="buttonArea flexbox-space-between">
    <div id="loadMeisaiPattern" class="normal-button text-button">戻る</div>
    <div id="loadMeisaiSetPattern" class="normal-button text-button">パターン内容設定</div>
</div>
<div id="detailArea_loadMeisaiSelectItem" class="gridLayout descriptionArea">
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
                            <div class="buttonArea">
                                <div id="toggleOn" class="normal-button text-button">全選択</div>
                                <div id="toggleOff" class="normal-button text-button">全解除</div>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', ['id'      => 'pits', 'value' => 'pits',
                                                                                'checked' => $defaultData['初期表示_PITS項目'] === '1']); ?>
                                <label for="pits">PITS項目</label>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', [
                                    'id'      => 'business_basic', 'value' => 'business_basic',
                                    'checked' => $defaultData['初期表示_業務用商品_基本'] === '1',
                                ]); ?>
                                <label for="business_basic">業務用商品（基本）</label>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', [
                                    'id'      => 'business_quality', 'value' => 'business_quality',
                                    'checked' => $defaultData['初期表示_業務用商品_品質'] === '1',
                                ]); ?>
                                <label for="business_quality">業務用商品（品質）</label>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', [
                                    'id'      => 'home_basic', 'value' => 'home_basic',
                                    'checked' => $defaultData['初期表示_家庭用商品_基本'] === '1',
                                ]); ?>
                                <label for="home_basic">家庭用商品（基本）</label>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', [
                                    'id'      => 'home_quality', 'value' => 'home_quality',
                                    'checked' => $defaultData['初期表示_家庭用商品_品質'] === '1',
                                ]); ?>
                                <label for="home_quality">家庭用商品（品質）</label>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', [
                                    'id'      => 'liquor_basic', 'value' => 'liquor_basic',
                                    'checked' => $defaultData['初期表示_酒類_基本'] === '1',
                                ]); ?>
                                <label for="liquor_basic">酒類（基本）</label>
                            </div>
                            <div class="padding-checkbox">
                                <?= $this->AspitFood->checkbox('shohinFilter', [
                                    'id'      => 'category_none', 'value' => 'category_none',
                                    'checked' => $defaultData['初期表示_カテゴリーなし'] === '1',
                                ]); ?>
                                <label for="category_none">カテゴリーなし</label>
                            </div>
                        </div>

                        <div id="shohin_header" class="bg_color_0 criteria-group-header image-button" data-target="shohinGroup">
                            <span id="toggleIcons_shohinGroup"><?= $this->AspitFood->toggleIcons('shohinGroup'); ?></span>
                            <label class="image-button">商品情報</label>
                        </div>
                        <div id="shohinGroup">
                            <?php foreach ($categoryData[0] as $key => $row): ?>
                                <div>
                                    <?= $this->AspitFood->checkbox('shohin_' . $key, ['id' => 'shohin_' . $key, 'class' => 'master_0 category_' . $row['ｶﾃｺﾞﾘｰCD']]); ?>
                                    <label for="<?= "shohin_" . $key ?>"><?= h($row['ｶﾃｺﾞﾘｰ名称']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="itf_header" class="bg_color_1 criteria-group-header image-button" data-target="itfGroup">
                            <span id="toggleIcons_itfGroup"><?= $this->AspitFood->toggleIcons('itfGroup'); ?></span>
                            <label class="image-button">ITF情報</label>
                        </div>
                        <div id="itfGroup">
                            <?php foreach ($categoryData[1] as $key => $row): ?>
                                <div>
                                    <?= $this->AspitFood->checkbox('ift_' . $key, ['id' => 'ift_' . $key, 'class' => 'master_1 category_' . $row['ｶﾃｺﾞﾘｰCD']]); ?>
                                    <label for="<?= "ift_" . $key ?>"><?= h($row['ｶﾃｺﾞﾘｰ名称']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="breakdown_header" class="bg_color_2 criteria-group-header image-button" data-target="breakdownGroup">
                            <span id="toggleIcons_breakdownGroup"><?= $this->AspitFood->toggleIcons('breakdownGroup'); ?></span>
                            <label class="image-button">内訳情報</label>
                        </div>
                        <div id="breakdownGroup">
                            <div><?= $this->AspitFood->checkbox('breakdown', ['id' => 'breakdown', 'class' => 'master_2 category_1']); ?>
                                <label for="breakdown">内訳情報</label>
                            </div>
                        </div>

                        <div id="attached_header" class="bg_color_3 criteria-group-header image-button" data-target="attachedGroup">
                            <span id="toggleIcons_attachedGroup"><?= $this->AspitFood->toggleIcons('attachedGroup'); ?></span>
                            <label class="image-button">画像添付ファイル情報</label>
                        </div>
                        <div id="attachedGroup">
                            <div><?= $this->AspitFood->checkbox('attached', ['id' => 'attached', 'class' => 'master_3 category_1']); ?>
                                <label for="attached">画像添付ファイル情報</label>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::MAKER): ?>
                    <tr class="shokuzaiArea">
                        <td class="light-color">食材情報</td>
                    </tr>
                    <tr class="shokuzaiArea">
                        <td class="innerArea">
                            <div class="border">
                                <div id="shokuzai_header" class="bg_color_9 criteria-group-header">
                                    <span id="toggleIcons_shokuzai" class="image-button"><?= $this->AspitFood->toggleIcons('shokuzaiGroup'); ?></span>
                                    <label>食材マスタ情報</label>
                                </div>
                                <div id="shokuzaiGroup">
                                    <div><?= $this->AspitFood->checkbox('shokuzai', ['id' => 'shokuzai', 'class' => 'master_9']); ?>
                                        <label for="shokuzai">企業食材情報</label>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="criteria-group-header">項目選択</div>
        <div class="border-box">
            <div class="right-block">
                <div id="addAll_top" class="text-button input-button normal-color-button">全て追加</div>
            </div>
            <table id="selectTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                    <?php if ($requestData["pageType"] === "DL"): ?>
                        <td class="criteria-cell-label center">UL</td>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alwaysListData as $key => $row): ?>
                    <tr class="addRow always">
                        <td class="order" style="display:none;">
                            <?= $this->AspitFood->text('order[]', 4, ["value" => h($row['表示順_設定'])]); ?>
                            <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                            <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                        </td>
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                <?= h($row['表示用項目名']) ?>
                                <input type="hidden" class="id" value="">
                            </span>
                            <?php else: ?>
                                <span><?= h($row['表示用項目名']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="center">
                            <?php if ($requestData["pageType"] === "DL"): ?>
                                <div class="text-button select-button normal-color-button"
                                     data-add="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">追加
                                </div>
                                <span style="display:none;">済</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($requestData["pageType"] === "DL"): ?>
                            <td class="table-cell-center">
                                <?= h($row['UL項目区分名称']) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($shohinListData as $key => $row): ?>
                    <tr class="addRow bg_color_<?= h($row['ﾏｽﾀ識別CD']); ?> <?= h($row['フィルター']) ?>" style="display:none;">
                        <td class="order" style="display:none;">
                            <?= $this->AspitFood->text('order[]', 4, ["value" => h($row['表示順_設定'])]); ?>
                            <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                            <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                        </td>
                        <td>
                            <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                      data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="">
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
                        </td>
                        <?php if ($requestData["pageType"] === "DL"): ?>
                            <td class="table-cell-center">
                                <?= h($row['UL項目区分名称']) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::MAKER): ?>
                    <?php foreach ($shokuzaiListData as $key => $row): ?>
                        <tr class="addRow bg_color_9 master_9" style="display:none;">
                            <td class="order" style="display:none;">
                                <?= $this->AspitFood->text('order[]', 4, ["value" => h($row['表示順_設定'])]); ?>
                                <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                                <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                            </td>
                            <td>
                                <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                    <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                          data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                        <?= h($row['表示用項目名']) ?>
                                        <input type="hidden" class="id" value="">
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
                            </td>
                            <?php if ($requestData["pageType"] === "DL"): ?>
                                <td class="table-cell-center">
                                    <?= h($row['UL項目区分名称']) ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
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
        <div class="criteria-group-header">項目選択</div>
        <div class="border-box">
            <div class="right-block">
                <div id="releaseAll_top" class="text-button input-button normal-color-button">全て解除</div>
            </div>
            <table id="setTable" class="criteria-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label center order">項目順</td>
                    <td class="criteria-cell-label center">項目名</td>
                    <td class="criteria-cell-label center select">選択</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alwaysListData as $key => $row): ?>
                    <?php if (empty($requestData["patternId"]) || $row['ｾｯﾄ済みﾌﾗｸﾞ']): ?>
                        <tr>
                            <td class="order">
                                <?= $this->AspitFood->text('order[]', 4, ["value" => h($row['表示順_設定'])]); ?>
                                <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                                <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                            </td>
                            <td>
                                <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                    <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                          data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="">
                                </span>
                                <?php else: ?>
                                    <span><?= h($row['表示用項目名']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="center">
                                <?php if ($requestData["pageType"] === "DL"): ?>
                                    <div class="text-button select-button normal-color-button"
                                         data-release="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">解除
                                    </div>
                                <?php else: ?>
                                    <span class="required" data-release="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">必須</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php foreach ($setListData as $key => $row): ?>
                    <?php if (!$row['常時表示ﾌﾗｸﾞ']): ?>
                        <tr class="bg_color_<?= h($row['ﾏｽﾀ識別CD']); ?> <?= h($row['非表示真偽'] ? 'display-none' : '') ?>">
                            <td class="order">
                                <?= $this->AspitFood->text('order[]', 4, ["value" => h($row['表示順_設定'])]); ?>
                                <?= $this->AspitFood->hidden('masterCode[]', ["value" => h($row['ﾏｽﾀ識別CD'])]); ?>
                                <?= $this->AspitFood->hidden('num[]', ["value" => h($row['項目連番'])]); ?>
                            </td>
                            <td>
                                <?php if (h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'])): ?>
                                    <span class="description" data-title="<?= h($row['表示用項目名']) ?>"
                                          data-contents="<?= h($row['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?= h($row['表示用項目名']) ?>
                                    <input type="hidden" class="id" value="">
                                </span>
                                <?php else: ?>
                                    <span><?= h($row['表示用項目名']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="center">
                                <?php if (h($requestData["pageType"]) === "UL" && $row['必須区分'] === "1"): ?>
                                    <span class="required" data-release="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">必須</span>
                                <?php else: ?>
                                    <div class="text-button select-button normal-color-button"
                                         data-release="<?= h($row['ﾏｽﾀ識別CD']) . '_' . h($row['項目連番']) ?>">解除
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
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
<div class="buttonArea flexbox-space-between">
    <div id="loadMeisaiPattern_bottom" class="normal-button text-button">戻る</div>
    <div id="loadMeisaiSetPattern_bottom" class="normal-button text-button">パターン内容設定</div>
</div>
<input type="hidden" id="resultCode_loadMeisaiSelectItem" value="<?= h($resultCode) ?>"/>

