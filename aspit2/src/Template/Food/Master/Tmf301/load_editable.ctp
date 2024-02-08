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
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                業態名称
                <input type="hidden" class="id" value="description_enableSearchGyotaiName">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->select('gyotaiName', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            メニューコード
            <span class="form-input-validation">（半角13文字以内）</span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('menuCode', 8, ['class' => 'numeric-8', 'val' => $settingList['メニューCD']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            分類設定区分
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO valを設定する-->
                <?= $this->AspitFood->radio('menuBunruiKubun', [1 => '業態', 2 => '店舗'], ['val' => '1']); ?>
                <span id="set_menuBunruiKubun" class="text-button input-button normal-color-button">設定</span>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            メニュー分類1
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO $optionsを設定する-->
                <?= $this->AspitFood->select('menuCategory_1', [1, 11, 111], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            メニュー分類2
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO $optionsを設定する-->
                <?= $this->AspitFood->select('menuCategory_2', [2, 22, 222], ['class' => 'width-full', 'multiple' => true, 'value' => 0]) ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            販売チャネル
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO $optionsを設定する-->
                <?= $this->AspitFood->select('saleChannel', [0, 00, 000], ['class' => 'width-full', 'multiple' => false, 'value' => 0]) ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            包材代
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('packingMaterialFee', 8, ['class' => 'numeric-8', 'val' => $settingList['包材代']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            終了日
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO minYear,maxYearを設定する-->
                <?= $this->AspitFood->nengappi('endDate', 0, 5000,
                    '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                <span class="form-input-information">メニューの終了日を入力します。</span>
            </div>
        </td>
    </tr>
    <tr>
        <td>
        </td>
        <td class="criteria-cell-label table-cell-center ">
            <label>現情報</label>
        </td>
        <td class="criteria-cell-label table-cell-center ">
            <label>新情報</label>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            予約日
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO minYear,maxYearを設定する-->
                <?= $this->AspitFood->nengappi('reserveDate', 0, 5000,
                    '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
            </div>
        </td>
        <td>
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
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('menuName', 8, ['class' => 'numeric-8', 'val' => $settingList['メニュー名称']]); ?>
                <div class="form-input-validation">（全角25文字以内）</div>
            </div>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('menuNameNew', 8, ['class' => 'numeric-8', 'val' => $settingList['新メニュー名称']]); ?>
                <div class="form-input-validation">（全角25文字以内）</div>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            メニュー部門名称
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO $optionsを設定する-->
                <?= $this->AspitFood->select('menuBumon', [10, 100, 1000], ['class' => 'width-full', 'multiple' => false, 'value' => 0]) ?>
            </div>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <!--TODO $optionsを設定する-->
                <?= $this->AspitFood->select('menuBumonNew', [20, 200, 2000], ['class' => 'width-full', 'multiple' => false, 'value' => 0]) ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            発注リードタイム
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('hacchuLeadTime', 8, ['class' => 'numeric-8', 'val' => $settingList['発注リードタイム']]); ?>
            </div>
        </td>
        <td>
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
                <span id="set_menuBunruiKubun" class="text-button input-button normal-color-button">設定</span>
            </div>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('baikaNew', 8, ['class' => 'numeric-8', 'val' => $settingList['新売価']]); ?>
                <span id="recipiGenkaReflect" class="text-button input-button normal-color-button">設定</span>
            </div>
        </td>
    </tr>
</table>
<input type="hidden" id="resultCode_loadEditable" value="<?= h($resultCode) ?>"/>
