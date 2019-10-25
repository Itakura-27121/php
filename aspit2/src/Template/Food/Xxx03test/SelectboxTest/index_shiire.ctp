<?php
//インポート
use App\View\AspitFoodView;

/**
 * セレクトボックステスト画面のCTPファイル（仕入先ログオン用）
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $originalList
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<li id="commandInitializeSelectbox" class="text-button command-button">セレクト<br>ボックス<br>初期化</li>
<li id="commandReset" class="text-button command-button display-none">リセット</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">セレクトボックステスト</div>
        <div class="title-sub">仕入先ユーザ用</div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<div class="criteria-none-tab">
    <table class="criteria-table">
        <thead>
        <tr>
            <td class="table-cell-center" style="border: 1px solid #cccccc; width: 45px;">可否</td>
            <td class="table-cell-center" style="border: 1px solid #cccccc; width: 150px;">ラベル</td>
            <td class="table-cell-center" style="border: 1px solid #cccccc;">セレクトボックス</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kigyo', ['id' => 'use_kigyo', 'class' => 'use-check', 'data-selector' => '#kigyo', 'checked' => true]) ?>
            </td>
            <td class="criteria-cell-label-search" id="kigyoSearchContainer">
                <label>企業<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_tenpo', ['id' => 'use_tenpo', 'class' => 'use-check', 'data-selector' => '#tenpo', 'checked' => true]) ?>
            </td>
            <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                <label>店舗<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
            </td>
            <td class="criteria-cell-label-search" id="shiiresakiShokuzaiSearchContainer">
                <label>仕入先食材<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresakiShokuzai'); ?>
                <div>（choiceモード）</div>
            </td>
            <td>
                <?= $this->AspitFood->text('shiiresakiShokuzai', 13, ['class' => 'numeric-13']) ?>
                <span id="shiiresakiShokuzaiName"></span>
                <div>
                    返却ラベルの形式：
                    <?= $this->AspitFood->select('labelType', ['name' => '名称', 'codeName' => '（コード）名称'], ['value' => 'name']) ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
            </td>
            <td class="criteria-cell-label-search" id="shiiresakiShokuzaiAddContainer">
                <label>仕入先食材<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresakiShokuzai'); ?>
                <div>（addモード）</div>
            </td>
            <td>
                <?= $this->AspitFood->text('shiiresakiShokuzai_1', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('shiiresakiShokuzai_2', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('shiiresakiShokuzai_3', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('shiiresakiShokuzai_4', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('shiiresakiShokuzai_5', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('shiiresakiShokuzai_6', 100, ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_bumon', ['id' => 'use_bumon', 'class' => 'use-check', 'data-selector' => '#bumon', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                部門
            </td>
            <td>
                <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_daibunrui', ['id' => 'use_daibunrui', 'class' => 'use-check', 'data-selector' => '#daibunrui', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label-search" id="daibunruiSearchContainer">
                <label>大分類<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('daibunrui'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('daibunrui', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_chubunrui', ['id' => 'use_chubunrui', 'class' => 'use-check', 'data-selector' => '#chubunrui', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label-search" id="chubunruiSearchContainer">
                <label>中分類<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('chubunrui'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('chubunrui', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_shiiresakiDeliveryPattern', ['id' => 'use_shiiresakiDeliveryPattern', 'class' => 'use-check', 'data-selector' => '#shiiresakiDeliveryPattern', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                仕入先配送パターン
            </td>
            <td>
                <?= $this->AspitFood->select('shiiresakiDeliveryPattern', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_eigyosho', ['id' => 'use_eigyosho', 'class' => 'use-check', 'data-selector' => '#eigyosho', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label-search" id="eigyoshoSearchContainer">
                <label>営業所<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('eigyosho'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_deliveryRouteGroup', ['id' => 'use_deliveryRouteGroup', 'class' => 'use-check', 'data-selector' => '#deliveryRouteGroup', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>配送ルートグループ</label>
            </td>
            <td>
                <?= $this->AspitFood->select('deliveryRouteGroup', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_deliveryRoute', ['id' => 'use_deliveryRoute', 'class' => 'use-check', 'data-selector' => '#deliveryRoute', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>配送ルート</label>
            </td>
            <td>
                <?= $this->AspitFood->select('deliveryRoute', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_shiwakeGroup', ['id' => 'use_shiwakeGroup', 'class' => 'use-check', 'data-selector' => '#shiwakeGroup', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>仕分グループ</label>
            </td>
            <td>
                <?= $this->AspitFood->select('shiwakeGroup', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_location', ['id' => 'use_location', 'class' => 'use-check', 'data-selector' => '#location', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>ロケーション</label>
            </td>
            <td>
                <?= $this->AspitFood->select('location', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kamoku', ['id' => 'use_kamoku', 'class' => 'use-check', 'data-selector' => '#kamoku', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label-search" id="kamokuSearchContainer">
                <label>科目<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('kamoku'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_shokuzaiShoninRoute', ['id' => 'use_shokuzaiShoninRoute', 'class' => 'use-check', 'data-selector' => '#shokuzaiShoninRoute', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                食材承認ルート
            </td>
            <td>
                <?= $this->AspitFood->select('shokuzaiShoninRoute', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
            </td>
            <td class="criteria-cell-label-search" id="unitSearchContainer">
                <label>単位<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('unit'); ?>
            </td>
            <td>
                <?= $this->AspitFood->text('unit', 4, ['class' => 'alphabet']) ?>
                <span id="unitName"></span>
            </td>
        </tr>
        </tbody>
    </table>
</div>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
