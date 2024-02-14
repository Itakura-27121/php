<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」の参照確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<div>参照画面</div>
<div id="criteria-area_loadConfirm">
    <div id="criteriaTabContent_base_loadConfirm">
        <div id="actionResetCriteria_base_loadConfirm" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <table id="criteriaTable_loadConfirm" class="criteria-table">
            <colgroup id="baseTableColGroup_loadConfirm">
                <col>
                <col>
                <col>
                <col>
                <col>
            </colgroup>
            <tbody>
            <tr>
                <td class="criteria-cell-label">
                    業態名称
                </td>
                <td colspan="4">
                    業態名称
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニューコード
                </td>
                <td colspan="4">
                    メニューコード
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    分類設定区分
                </td>
                <td colspan="4">
                    分類設定区分
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類1
                </td>
                <td colspan="4">
                    メニュー分類1
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類2
                </td>
                <td colspan="4">
                    メニュー分類2
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    販売チャネル
                </td>
                <td colspan="4">
                    販売チャネル
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    包材代
                </td>
                <td colspan="4">
                    包材代
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    終了日
                </td>
                <td colspan="4">
                    終了日
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                </td>
                <td class="criteria-cell-label table-cell-center" colspan="2">
                    <label>現情報</label>
                </td>
                <td class="criteria-cell-label table-cell-center" colspan="2">
                    <label>新情報</label>
                </td>
            </tr>
            <tr>
                <td class=" criteria-cell-label">
                    予約日
                </td>
                <td colspan="2">
                    予約日(現）
                </td>
                <td colspan="2">
                    予約日(新）
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー名称
                </td>
                <td colspan="2">
                    メニュー名称（現）
                </td>
                <td colspan="2">
                    メニュー名称（新）
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー部門名称
                </td>
                <td colspan="2">
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('menuBumonNew', [20, 200, 2000], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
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
                        <?= $this->AspitFood->text('hacchuLeadTime', 8, ['class' => 'numeric-8', 'val' => $settingList['発注リードタイム']]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('hacchuLeadTimeNew', 8, ['class' => 'numeric-8', 'val' => $settingList['新発注リードタイム']]); ?>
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
                        <?= $this->AspitFood->text('baika', 8, ['class' => 'numeric-8', 'val' => $settingList['売価']]); ?>
                    </div>
                </td>
                <td>
                    <span id="recipiGenkaReflect" class="text-button input-button normal-color-button">レシピ原価反映</span>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('baikaNew', 8, ['class' => 'numeric-8', 'val' => $settingList['新売価']]); ?>
                    </div>
                </td>
                <td>
                    <span id="recipiGenkaReflectNew" class="text-button input-button normal-color-button">レシピ原価反映</span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
            <span class="description">
                原価再計算用税区分
                <input type="hidden" class="id" value="description_enableSearchGenkaAgainCalcTaxKubun">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <!--TODO valを設定する-->
                        <?= $this->AspitFood->radio('genkaAgainCalcTaxKubun', [1 => '税込', 2 => '税抜'], ['val' => '2']); ?>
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
                        <?= $this->AspitFood->text('genka', 8, ['class' => 'numeric-8', 'val' => $settingList['原価']]); ?>
                        <span id="genka_reCalculate" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td></td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaNew', 8, ['class' => 'numeric-8', 'val' => $settingList['新原価']]); ?>
                        <span id="genkaNew_reCalculate" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    原価率
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaRate', 8, ['class' => 'numeric-8', 'val' => $settingList['原価']]); ?>
                        <span id="genkaRate_reCalculate" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td></td>
                <td>
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('genkaRateNew', 8, ['class' => 'numeric-8', 'val' => $settingList['新原価']]); ?>
                        <span id="genkaRateNew_reCalculate" class="text-button input-button normal-color-button text-button-size">再計算</span>
                    </div>
                </td>
                <td></td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    ABC区分
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('abcKubun', [110, 1100, 11000], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('abcKubunNew', [220, 2200, 22000], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税区分
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('taxKubun', [110, 1100, 11000], ['class' => 'width-auto', 'multiple' => false, 'value' => 0]) ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('taxKubunNew', [220, 2200, 22000], ['class' => 'width-auto', 'multiple' => false, 'value' => 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    消費税率区分
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO valを設定する-->
                        <?= $this->AspitFood->radio('taxRateKubun', [1 => '標準税率', 2 => '軽減税率'], ['val' => '1']); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO valを設定する-->
                        <?= $this->AspitFood->radio('taxRateKubunNew', [1 => '標準税率', 2 => '軽減税率'], ['val' => '1']); ?>
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<input type="hidden" id="resultCode_loadConfirm" value="<?= h($resultCode) ?>"/>
