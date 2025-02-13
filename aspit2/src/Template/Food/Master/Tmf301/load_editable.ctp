<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」の編集画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $menuData
 * @var array         $menuBunruiList_1
 * @var array         $menuBunrui_1
 * @var array         $menuBunruiList_2
 * @var array         $menuBunrui_2
 * @var array         $saleChannelList
 * @var string        $nextMode
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.3.25a  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 * @version  Rev 25.2.13  V2A9-1199 店舗メニューマスタ  消費税率区分 (help-13184) by 伊藤
 */
?>
<?php
$minYear = DateTimeUtility::MIN_YEAR;
$maxYear = DateTimeUtility::MAX_YEAR;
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
                <td id="<?= in_array($nextMode, ['showUpdate', 'backToUpdate']) ? "idGyotaiSearchDummy" : "idGyotaiSearch" ?>"
                    class="criteria-cell-label-search">
                    <span>
                        <label>業態名称</label>
                        <?= in_array($nextMode, ['showUpdate', 'backToUpdate']) ? '' : $this->AspitFood->loupeIcon(); ?>
                    </span>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?php if (in_array($nextMode, ['showUpdate', 'backToUpdate'])): ?>
                            <?= $menuData['gyotaiName'] ?>
                            <?= $this->AspitFood->hidden('gyotaiCode', ['val' => $menuData['gyotaiCode']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('gyotaiCode', [], ['class' => 'width-select']) ?>
                        <?php endif ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>メニューコード</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="4">
                    <span class="cell-criteria-field">
                        <?php if (in_array($nextMode, ['showUpdate', 'backToUpdate'])): ?>
                            <?= $menuData['menuCode'] ?>
                            <?= $this->AspitFood->hidden('menuCode', ['val' => $menuData['menuCode']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->text('menuCode', 14, ['class' => 'numeric-13', 'val' => $menuData['menuCode']]); ?>
                            <span class="form-input-validation">（半角14文字以内）</span>
                        <?php endif; ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>分類設定区分</label>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('menuBunruiSetting', [0 => '業態', 2 => '共通'], ['val' => $menuData['menuBunruiSetting'] != "" ? $menuData['menuBunruiSetting'] : 0]); ?>
                        <span id="setMenuBunruiSetting" class="text-button input-button normal-color-button text-button-size display-none">設定</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>メニュー分類1</label>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuBunrui_1', $menuBunruiList_1,
                            ['class'    => 'width-select',
                             'multiple' => true,
                             'value'    => $menuBunrui_1 !== [] ? $menuBunrui_1 : 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>メニュー分類2</label>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuBunrui_2', $menuBunruiList_2,
                            ['class'    => 'width-select',
                             'multiple' => true,
                             'value'    => $menuBunrui_2 !== [] ? $menuBunrui_2 : 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>販売チャネル</label>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('saleChannel', $saleChannelList, ['class' => 'width-select', 'value' => $menuData['saleChannel'] ?? 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>包材代</label>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('packingMaterialFee', 8, ['class' => 'numeric-8', 'val' => $menuData['packingMaterialFee'] ?? 0]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>終了日</label>
                </td>
                <td colspan="4">
                    <div class="cell-criteria-field date-format">
                        <?= $this->AspitFood->nengappi('endDate', $minYear, $maxYear,
                            $menuData['endDate'] ?? '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                        <span class="form-input-information">メニューの終了日を入力します。</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                </td>
                <td class="criteria-cell-label table-cell-center " colspan="2">
                    <label>現情報</label>
                </td>
                <td class="criteria-cell-label table-cell-center " colspan="2">
                    <div class="left-button-and-center-label">
                        <span id="oldCopy"
                              class="text-button input-button normal-color-button display-none">現情報を複写</span>
                        <label class="label-with-button">新情報</label>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>予約日</label>
                </td>
                <td colspan="2">
                    <div class="cell-criteria-field date-format">
                        <?= $this->AspitFood->nengappi('reserveDateOld', $minYear, $maxYear,
                            $menuData['reserveDateOld'] ?? '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div id="reserveDateNewArea" class="cell-criteria-field date-format">
                        <?= $this->AspitFood->nengappi('reserveDateNew', $minYear, $maxYear,
                            $menuData['reserveDateNew'] ?? '', ['class' => 'new-items', 'prependBlank' => true, 'unlimitedYear' => true, 'disabled' => true]); ?>
                    </div>
                    <div id="reserveDateNewDummyArea" class="cell-criteria-field date-format display-none">
                        <?= $this->AspitFood->nengappi('reserveDateNewDummy', $minYear, $maxYear,
                            '', ['class' => 'new-items', 'prependBlank' => true, 'unlimitedYear' => true, 'disabled' => true]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>メニュー名称</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="2">
                    <span class="flexbox-flex-start">
                        <?= $this->AspitFood->text('menuNameOld', 50, ['class' => 'width-full', 'val' => $menuData['menuNameOld'], 'placeholder' => 'ラーメン']); ?>
                    </span>
                    <div class="menuName-validation">
                        <span class="form-input-validation">（全角25文字以内）</span>
                    </div>
                </td>
                <td colspan="2">
                    <span class="flexbox-flex-start">
                        <?= $this->AspitFood->text('menuNameNew', 50, ['class' => 'width-full new-items', 'val' => $menuData['menuNameNew'], 'placeholder' => 'ラーメン', 'disabled' => true]); ?>
                    </span>
                    <div class="menuName-validation">
                        <span class="form-input-validation">（全角25文字以内）</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>メニュー部門名称</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuBumonOld', [], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('menuBumonNew', [], ['class' => 'width-select  new-items', 'multiple' => false, 'value' => 0, 'disabled' => true]) ?>
                        <?= $this->AspitFood->select('menuBumonNewDummy', [], ['class' => 'width-select display-none new-items', 'multiple' => false, 'value' => 0, 'disabled' => true]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>発注リードタイム</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('hacchuLeadTimeOld', 1, ['class' => 'numeric-8', 'val' => $menuData['hacchuLeadTimeOld'], 'placeholder' => '0']); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('hacchuLeadTimeNew', 1, ['class' => 'numeric-8  new-items', 'val' => $menuData['hacchuLeadTimeNew'], 'placeholder' => '0', 'disabled' => true]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>売価</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('baikaOld', 6, ['class' => 'numeric-8', 'val' => $menuData['baikaOld'], 'placeholder' => '0']); ?>
                    </div>
                </td>
                <td>
                    <span id="recipeGenkaReflectOld" class="text-button input-button normal-color-button disabled-button">レシピ原価反映</span>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('baikaNew', 6, ['class' => 'numeric-8 new-items', 'val' => $menuData['baikaNew'], 'placeholder' => '0', 'disabled' => true]); ?>
                    </div>
                </td>
                <td>
                    <span id="recipeGenkaReflectNew" class="text-button input-button normal-color-button disabled-button">レシピ原価反映</span>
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
                    <label>原価</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?php if ($menuData['menuGenkaDecimalFlg'] == 0) { ?>
                            <?= $this->AspitFood->text('genkaOld', 6, ['class' => 'numeric-8', 'val' => $menuData['genkaOld'], 'placeholder' => '0']); ?>
                        <?php } else { ?>
                            <?= $this->AspitFood->text('genkaOld', 9, ['class' => 'numeric-8', 'val' => $menuData['genkaOld'], 'placeholder' => '0']); ?>
                        <?php } ?>
                        <span id="recalculateGenkaOld" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaOld"></td>
                <td>
                    <div class="flexbox-flex-start">
                        <?php if ($menuData['menuGenkaDecimalFlg'] == 0) { ?>
                            <?= $this->AspitFood->text('genkaNew', 6, ['class' => 'numeric-8 new-items', 'val' => $menuData['genkaNew'], 'placeholder' => '0', 'disabled' => true]); ?>
                        <?php } else { ?>
                            <?= $this->AspitFood->text('genkaNew', 9, ['class' => 'numeric-8 new-items', 'val' => $menuData['genkaNew'], 'placeholder' => '0', 'disabled' => true]); ?>
                        <?php } ?>
                        <span id="recalculateGenkaNew"
                              class="text-button input-button normal-color-button text-button-size display-none">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaNew"></td>
            </tr>
            <tr>
                <td class=" criteria-cell-label">
                    <label>原価率</label>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaRateOld', 6, ['class' => 'numeric-8', 'val' => $menuData['genkaRateOld'], 'placeholder' => '0']); ?>
                        <span id="recalculateGenkaRateOld" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaRateOld"></td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaRateNew', 6, ['class' => 'numeric-8 new-items', 'val' => $menuData['genkaRateNew'], 'placeholder' => '0', 'disabled' => true]); ?>
                        <span id="recalculateGenkaRateNew"
                              class="text-button input-button normal-color-button text-button-size display-none">再計算</span>
                    </div>
                </td>
                <td id="recipeGenkaRateNew"></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>ABC区分</label>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('abcKubunOld', [0 => '商品別集計', 1 => '単価別集計'], ['class' => 'width-select', 'value' => $menuData['abcKubunOld'] ?? 0]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('abcKubunNew', [0 => '商品別集計', 1 => '単価別集計'], ['class' => 'width-select new-items', 'value' => $menuData['abcKubunNew'] ?? 0, 'disabled' => true]) ?>
                        <?= $this->AspitFood->select('abcKubunNewDummy', [], ['class' => 'width-select display-none new-items', 'disabled' => true]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>消費税区分</label>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('taxKubunOld', [0 => '外税', 1 => '内税', 2 => '非課税'], ['class' => 'width-auto', 'value' => $menuData['taxKubunOld'] ?? 1]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->select('taxKubunNew', [0 => '外税', 1 => '内税', 2 => '非課税'], ['class' => 'width-auto new-items', 'value' => $menuData['taxKubunNew'] === "" ? 1 : $menuData['taxKubunNew'], 'disabled' => true]) ?>
                        <?= $this->AspitFood->select('taxKubunNewDummy', [], ['class' => 'width-auto display-none new-items', 'disabled' => true]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>消費税率区分</label>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('taxRateKubunOld', [1 => '標準税率', 0 => '軽減税率'], ['val' => $menuData['taxRateKubunOld'] ?? 1]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div id="taxRateKubunNewArea" class="flexbox-flex-start">
                        <?= $this->AspitFood->radio('taxRateKubunNew', [1 => '標準税率', 0 => '軽減税率'], ['class' => 'new-items', 'val' => $menuData['taxRateKubunNew'] === "" || is_null($menuData['taxRateKubunNew']) ? 1 : $menuData['taxRateKubunNew'], 'disabled' => true]); ?>
                    </div>
                    <div id="taxRateKubunNewDummyArea" class="flexbox-flex-start display-none">
                        <?= $this->AspitFood->radio('taxRateKubunNewDummy', [1 => '標準税率', 0 => '軽減税率'], ['class' => 'new-items', 'disabled' => true]); ?>
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<?php /* 確認画面/完了画面での名称表示用 */ ?>
<?= $this->AspitFood->hidden('gyotaiName'); ?>
<?= $this->AspitFood->hidden('menuBunruiName1'); ?>
<?= $this->AspitFood->hidden('menuBunruiName2'); ?>
<?= $this->AspitFood->hidden('saleChannelName'); ?>
<?= $this->AspitFood->hidden('menuBumonOldName'); ?>
<?= $this->AspitFood->hidden('abcKubunOldName'); ?>
<?= $this->AspitFood->hidden('taxKubunOldName'); ?>
<?= $this->AspitFood->hidden('menuBumonNewName'); ?>
<?= $this->AspitFood->hidden('abcKubunNewName'); ?>
<?= $this->AspitFood->hidden('taxKubunNewName'); ?>
<?= $this->AspitFood->hidden('recipeGenkaOldValue'); ?>
<?= $this->AspitFood->hidden('recipeGenkaRateOldValue'); ?>
<?= $this->AspitFood->hidden('recipeGenkaNewValue'); ?>
<?= $this->AspitFood->hidden('recipeGenkaRateNewValue'); ?>
<?= $this->AspitFood->hidden('menuBumonOldValue', ['val' => h($menuData['menuBumonOld'])]); ?>
<?= $this->AspitFood->hidden('menuBumonNewValue', ['val' => h($menuData['menuBumonNew'])]); ?>
<input type="hidden" id="resultCode_loadEditable" value="<?= h($resultCode) ?>"/>
<?php if ($menuData): ?>
    <?php /* レシピ原価反映処理関連で使う（バッチ起動用の引数） */ ?>
    <input type="hidden" id="recipeFlg" value="<?= h($menuData['menuNameNewFlg'] ? 1 : 0) ?>"/>
    <input type="hidden" id="gyotaiCode" value="<?= h($menuData['gyotaiCode']) ?>"/>
    <input type="hidden" id="menuCode" value="<?= h($menuData['menuCode']) ?>"/>
<?php endif ?>
<?= $this->AspitFood->hidden('menuGenkaDecimalFlg', ['val' => $menuData['menuGenkaDecimalFlg']]); ?>
<?= $this->AspitFood->formEnd(); ?>
