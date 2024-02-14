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
 * @var array         $settingList
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<div>編集画面</div>
<div id="criteria-area">
    <div id="criteriaTabContent_base">
        <div id="actionResetCriteria_base" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
        <table id="criteriaTable" class="criteria-table">
            <colgroup id="baseTableColGroup">
                <col>
                <col>
                <col>
                <col>
                <col>
            </colgroup>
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
                        <?= $this->AspitFood->select('gyotaiName', [], ['class' => 'width-select', 'multiple' => false]) ?>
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
                        <?= $this->AspitFood->text('menuCode', 14, ['class' => 'numeric-13', 'val' => $settingList['メニューCD']]); ?>
                        <span class="form-input-validation">（半角13文字以内）</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    分類設定区分
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <!--TODO valを設定する-->
                        <?= $this->AspitFood->radio('menuBunruiKubun', [1 => '業態', 2 => '店舗'], ['val' => '1']); ?>
                        <span id="set_menuBunruiKubun" class="text-button input-button normal-color-button text-button-size">設定</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類1
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('menuCategory_1', [1, 11, 111], ['class' => 'width-select', 'multiple' => true, 'value' => 0]) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニュー分類2
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('menuCategory_2', [2, 22, 222], ['class' => 'width-select', 'multiple' => true, 'value' => 0]) ?>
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
                        <?= $this->AspitFood->select('saleChannel', [0, 00, 000], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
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
                        <?= $this->AspitFood->text('packingMaterialFee', 8, ['class' => 'numeric-8', 'val' => $settingList['包材代']]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    終了日
                </td>
                <td colspan="4">
                    <div class="flexbox-flex-start">
                        <!--TODO minYear,maxYearを設定する-->
                        <?= $this->AspitFood->nengappi('endDate', 0, 5000,
                            '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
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
                    <label>新情報</label>
                </td>
            </tr>
            <tr>
                <td class=" criteria-cell-label
                ">
                    予約日
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO minYear,maxYearを設定する-->
                        <?= $this->AspitFood->nengappi('reserveDate', 0, 5000,
                            '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    </div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <!--TODO minYear,maxYearを設定する-->
                        <?= $this->AspitFood->nengappi('reserveDateNew', 0, 5000,
                            '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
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
                        <?= $this->AspitFood->text('menuName', 8, ['class' => 'width-full', 'val' => $settingList['メニュー名称']]); ?>
                    </div>
                    <div class="form-input-validation">（全角25文字以内）</div>
                </td>
                <td colspan="2">
                    <div class="flexbox-flex-start">
                        <?= $this->AspitFood->text('menuNameNew', 8, ['class' => 'width-full', 'val' => $settingList['新メニュー名称']]); ?>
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
                        <!--TODO $optionsを設定する-->
                        <?= $this->AspitFood->select('menuBumon', [10, 100, 1000], ['class' => 'width-select', 'multiple' => false, 'value' => 0]) ?>
                    </div>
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
<input type="hidden" id="resultCode_loadEditable" value="<?= h($resultCode) ?>"/>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_enableSearchGenkaAgainCalcTaxKubun">
    <div class="flexbox-space-between">
        <div class="title-main">「原価再計算用税区分」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        再計算押下時の計算で使用する売価を税込・税抜で計算してから原価・原価率を求めます。
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>
