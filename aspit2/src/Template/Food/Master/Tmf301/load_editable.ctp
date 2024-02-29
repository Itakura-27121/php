<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」の編集画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $menuData
 * @var array         $menuCategoryList_1
 * @var array         $menuCategory_1
 * @var array         $menuCategoryList_2
 * @var array         $menuCategory_2
 * @var array         $saleChannelList
 * @var array         $settingList
 * @var boolean       $recipeFlg
 * @var int           $gyotaiCode
 * @var int           $menuCode
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'editableForm', 'type' => 'post']); ?>
<div id="criteriaAreaEditable">
    <div class="message-text">
        入力が完了したら「次へ」ボタンを押してください。
    </div>
    <div id="criteriaTabContentBase">
        <div id="actionResetCriteriaBase" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <table id="criteriaTableEditable" class="criteria-table">
            <tbody>
            <tr>
                <td class="criteria-cell-label">
            <span class="description">
                業態名称
                <?= $this->AspitFood->loupeIcon(); ?>
            </span>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?php if ($settingList['mode'] === "showUpdate"): ?>
                            <?= $menuData['gyotaiName'] ?>
                            <?= $this->AspitFood->hidden('gyotai', ['val' => $menuData['gyotaiCode']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-select']) ?>
                        <?php endif ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニューコード
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?php if ($settingList['mode'] === "showUpdate"): ?>
                            <?= $menuData['menuCode'] ?>
                            <?= $this->AspitFood->hidden('menuCode', ['val' => $menuData['menuCode']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->text('menuCode', 14, ['class' => 'numeric-13', 'val' => $menuData['menuCode']]); ?>
                            <span class="form-input-validation">（半角14文字以内）</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    分類設定区分
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('menuBunruiSetting', [1 => '業態', 2 => '共通'], ['val' => $menuData['menuBunruiSetting'] != "" ? $menuData['menuBunruiSetting'] : 1]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類1
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuCategory_1', $menuCategoryList_1,
                            ['class'    => 'width-select',
                             'multiple' => true,
                             'value'    => $menuCategory_1 ?? 0]) ?>
                    </div>
                </td>
                <td rowspan="2">
                    <div class="flexbox-flex-start">
                        <span id="setMenuBunruiSetting" class="text-button input-button normal-color-button text-button-size display-none">設定</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類2
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuCategory_2', $menuCategoryList_2,
                            ['class'    => 'width-select',
                             'multiple' => true,
                             'value'    => $menuCategory_2 ?? 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    販売チャネル
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('saleChannel', $saleChannelList, ['class' => 'width-select', 'value' => $menuData['saleChannel'] ?? 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    包材代
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('packingMaterialFee', 8, ['class' => 'numeric-8', 'val' => $menuData['包材代']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    終了日
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->nengappi('endDate', $settingList['MIN_YEAR'], $settingList['MAX_YEAR'],
                            $menuData['endDate'] ?? '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                        <span class="form-input-information">メニューの終了日を入力します。</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                </td>
                <td class="criteria-cell-label table-cell-center " colspan="2">
                    現情報
                </td>
                <td class="criteria-cell-label table-cell-center " colspan="2">
                    <span id="oldCopy"
                          class="text-button input-button normal-color-button display-none">現情報を複写</span>
                    新情報
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    予約日
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->nengappi('reserveDateOld', $settingList['MIN_YEAR'], $settingList['MAX_YEAR'],
                            $menuData['reserveDateOld'] ?? '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->nengappi('reserveDateNew', $settingList['MIN_YEAR'], $settingList['MAX_YEAR'],
                            $menuData['reserveDateNew'] ?? '', ['prependBlank' => true, 'unlimitedYear' => true, 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー名称
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('menuNameOld', 8, ['class' => 'width-full', 'val' => $menuData['menuNameOld']]); ?>
                    </div>
                    <div class="form-input-validation">（全角25文字以内）</div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('menuNameNew', 8, ['class' => 'width-full', 'val' => $menuData['menuNameNew'], 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                    </div>
                    <div class="form-input-validation">（全角25文字以内）</div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー部門名称
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuBumonOld', [], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuBumonNew', [], ['class' => 'width-select', 'multiple' => false, 'value' => 0, 'disabled' => ($settingList['mode'] !== "showUpdate")]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    発注リードタイム
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('hacchuLeadTimeOld', 8, ['class' => 'numeric-8', 'val' => $menuData['hacchuLeadTimeOld']]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('hacchuLeadTimeNew', 8, ['class' => 'numeric-8', 'val' => $menuData['hacchuLeadTimeNew'], 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    売価
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('baikaOld', 8, ['class' => 'numeric-8', 'val' => $menuData['baikaOld']]); ?>
                    </div>
                </td>
                <td>
                    <span id="recipeGenkaReflectOld" class="text-button input-button normal-color-button display-none">レシピ原価反映</span>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('baikaNew', 8, ['class' => 'numeric-8', 'val' => $menuData['baikaNew'], 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                    </div>
                </td>
                <td>
                    <span id="recipeGenkaReflectNew" class="text-button input-button normal-color-button display-none">レシピ原価反映</span>
                </td>
            </tr>
            <tr>
                <td class=" criteria-cell-label">
                    <span class="description">
                原価再計算用税区分
                <input type="hidden" class="id" value="description_enableSearchGenkaAgainCalcTaxKubun">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('genkaAgainCalcTaxKubun', ['1' => '税込', '2' => '税抜'], ['val' => $menuData['genkaAgainCalcTaxKubun'] ?? 2]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    原価
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaOld', 8, ['class' => 'numeric-8', 'val' => $menuData['genkaOld']]); ?>
                        <span id="recalculateGenkaOld" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaOld"></td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaNew', 8, ['class' => 'numeric-8', 'val' => $menuData['genkaNew'], 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                        <span id="recalculateGenkaNew"
                              class="text-button input-button normal-color-button text-button-size display-none">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaNew"></td>
            </tr>
            <tr>
                <td class=" criteria-cell-label">
                    原価率
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaRateOld', 8, ['class' => 'numeric-8', 'val' => $menuData['genkaRateOld']]); ?>
                        <span id="recalculateGenkaRateOld" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaRateOld"></td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaRateNew', 8, ['class' => 'numeric-8', 'val' => $menuData['genkaRateNew'], 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                        <span id="recalculateGenkaRateNew"
                              class="text-button input-button normal-color-button text-button-size display-none">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaRateNew"></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    ABC区分
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('abcKubunOld', [0 => '商品別集計', 1 => '単価別集計'], ['class' => 'width-select', 'value' => $menuData['abcKubunOld'] ?? 0]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('abcKubunNew', [0 => '商品別集計', 1 => '単価別集計'], ['class' => 'width-select', 'value' => $menuData['abcKubunNew'] ?? 0, 'disabled' => ($settingList['mode'] !== "showUpdate")]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税区分
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('taxKubunOld', [0 => '外税', 1 => '内税', 2 => '非課税'], ['class' => 'width-auto', 'value' => $menuData['taxKubunOld'] ?? 1]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('taxKubunNew', [0 => '外税', 1 => '内税', 2 => '非課税'], ['class' => 'width-auto', 'value' => $menuData['taxKubunNew'] ?? 1, 'disabled' => ($settingList['mode'] !== "showUpdate")]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税率区分
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('taxRateKubunOld', [1 => '標準税率', 2 => '軽減税率'], ['val' => $menuData['taxRateKubunOld'] ?? 1]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('taxRateKubunNew', [1 => '標準税率', 2 => '軽減税率'], ['val' => $menuData['taxRateKubunNew'] ?? 1, 'disabled' => ($settingList['mode'] !== "showUpdate")]); ?>
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<?php /* 確認画面/完了画面での名称表示用 */ ?>
<?= $this->AspitFood->hidden('gyotaiName'); ?>
<?= $this->AspitFood->hidden('menuCategoryName1'); ?>
<?= $this->AspitFood->hidden('menuCategoryName2'); ?>
<?= $this->AspitFood->hidden('saleChannelName'); ?>
<?= $this->AspitFood->hidden('menuBumonOldName'); ?>
<?= $this->AspitFood->hidden('abcKubunOldName'); ?>
<?= $this->AspitFood->hidden('taxKubunOldName'); ?>
<?= $this->AspitFood->hidden('menuBumonNewName'); ?>
<?= $this->AspitFood->hidden('abcKubunNewName'); ?>
<?= $this->AspitFood->hidden('taxKubunNewName'); ?>
<input type="hidden" id="resultCode_loadEditable" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="recipeFlg" value="<?= h($recipeFlg) ?>"/>
<input type="hidden" id="gyotaiCode" value="<?= h($gyotaiCode) ?>"/>
<input type="hidden" id="menuCode" value="<?= h($menuCode) ?>"/>
<?= $this->AspitFood->formEnd(); ?>
