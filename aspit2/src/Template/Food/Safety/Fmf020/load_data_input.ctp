<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の入力画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $settingList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<div class="flexbox-center">
    <span class="notice-message">
       各タブの入力が完了したら「次へ」ボタンを押してください。
    </span>
</div>
<?php /* ▼▼▼ 固定項目 ▼▼▼ */ ?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label table-cell-center" colspan="2">
            商品情報
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td>
            <div class="flexbox-flex-start">
            </div>
        </td>
    </tr>
    <?php //TODO: 承認機能を利用する場合のみ表示する。 ?>
    <tr>
        <td class="criteria-cell-label table-cell-center" colspan="2">
            承認情報
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            承認ルート
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('maxAmount', 8, ['class' => 'numeric-8', 'val' => $settingList['数量最大値']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label table-cell-center" colspan="2">
            表示項目の絞り込み
        </td>
    </tr>
    <tr>
        <td colspan="2">
            表示項目の絞り込み
        </td>
    </tr>
</table>
<?php /* ▲▲▲ 固定項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ タブ項目 ▼▼▼ */ ?>
<?php //TODO: id="xxx_loadData" 妥当か？ ?>
<?php //TODO: 枠だけ作成 ?>
<div id="tabArea_loadData" class="criteria-tab-area flexbox-flex-start">
    <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-on" data-tab-type="shohin">
        商品情報
    </div>
    <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off" data-tab-type="itf">
        ITF情報
    </div>
    <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off" data-tab-type="uchiwake">
        内訳情報
    </div>
    <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off" data-tab-type="image">
        画像・添付ファイル情報
    </div>
    <div class="criteria-tab-after"></div>
</div>

<div id="detailTabArea_loadData">
    <?php /* ★商品情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_shohin" class="criteria-tab-content">
        <div class="criteria-none-tab-area">
            <div id="actionResetCriteria_shohin" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
        <table id="shohinTable_loadData" class="detail-table">
            <thead>
            <tr>
                <td>商品情報</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td></td>
            </tr>
            </tbody>
        </table>
    </div>
    <?php /* ★商品情報の領域・ココマデ */ ?>

    <?php /* ★ITF情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_itf" class="criteria-tab-content display-none">
        <div class="criteria-none-tab-area">
            <div id="actionResetCriteria_itf" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
        <table id="itfTable_loadData" class="detail-table">
            <thead>
            <tr>
                <td>ITF情報</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td></td>
            </tr>
            </tbody>
        </table>
    </div>
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_uchiwake" class="criteria-tab-content display-none">
        <div class="criteria-none-tab-area">
            <div id="actionResetCriteria_uchiwake" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
        <table id="uchiwakeTable_loadData" class="detail-table">
            <thead>
            <tr>
                <td>内訳情報</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td></td>
            </tr>
            </tbody>
        </table>
    </div>
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_image" class="criteria-tab-content display-none">
        <div class="criteria-none-tab-area">
            <div id="actionResetCriteria_image" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
        <table id="imageTable_loadData" class="detail-table">
            <thead>
            <tr>
                <td>画像・添付ファイル情報</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td></td>
            </tr>
            </tbody>
        </table>
    </div>
    <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>
</div>
<?php /* ▲▲▲ タブ項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
<?php
/**
 * inputFormに含まれる名称かどうか判定
 *
 * TODO: ↑にあるinput要素を $nameList に追加？
 * TODO: $includeFormName がそもそもいらないかも
 *
 * @param string $name 名称
 * @return bool inputFormに含まれる名称の場合true
 */
$includeFormName = function (string $name) {
    $nameList = ['page', 'limit', 'aspitDummy', 'key'];
    if (in_array($name, $nameList)) {
        return true;
    }
    return false;
};
?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!$includeFormName($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /*▲▲▲ 引継ぎパラメータ ▲▲▲*/ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="viewType" value="<?= h($requestData['viewType']) ?>"/>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
