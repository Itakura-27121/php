<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * セレクトボックステスト画面のCTPファイル（企業ログオン用）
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
        <div class="title-sub">企業ユーザ用</div>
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
                <?php if ($fcmode == FcMode::FC_SEE || $fcmode == FcMode::FC_SER): ?>
                    <?= $this->AspitFood->checkbox('use_kigyo', ['id' => 'use_kigyo', 'class' => 'use-check', 'data-selector' => '#kigyo', 'checked' => true]) ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                企業
            </td>
            <td>
                <?php if ($fcmode == FcMode::FC_SEE || $fcmode == FcMode::FC_SER): ?>
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                <?php else: ?>
                    通常、FCジー・FCザー以外は企業セレクトを使用しない
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_chiku', ['id' => 'use_chiku', 'class' => 'use-check', 'data-selector' => '#chiku', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>地区</label>
            </td>
            <td>
                <?= $this->AspitFood->select('chiku', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_gyotai', ['id' => 'use_gyotai', 'class' => 'use-check', 'data-selector' => '#gyotai', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>業態</label>
            </td>
            <td>
                <?= $this->AspitFood->select('gyotai', [], ['class' => 'width-full', 'multiple' => true]) ?>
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
            <td class="criteria-cell-label-search" id="kigyoShokuzaiSearchContainer">
                <label>企業食材<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('kigyoShokuzai'); ?>
                <div>（choiceモード）</div>
            </td>
            <td>
                <?= $this->AspitFood->text('kigyoShokuzai', 13, ['class' => 'numeric-13']) ?>
                <span id="kigyoShokuzaiName"></span>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
            </td>
            <td class="criteria-cell-label-search" id="kigyoShokuzaiAddContainer">
                <label>企業食材<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('kigyoShokuzai'); ?>
                <div>（addモード）</div>
            </td>
            <td>
                <?= $this->AspitFood->text('kigyoShokuzai_1', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('kigyoShokuzai_2', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('kigyoShokuzai_3', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('kigyoShokuzai_4', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('kigyoShokuzai_5', 100, ['class' => 'width-full']) ?>
                <?= $this->AspitFood->text('kigyoShokuzai_6', 100, ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_busho', ['id' => 'use_busho', 'class' => 'use-check', 'data-selector' => '#busho', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>部署</label>
            </td>
            <td>
                <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kanriKubun0', ['id' => 'use_kanriKubun0', 'class' => 'use-check', 'data-selector' => '#kanriKubun0', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label" rowspan="4">
                <label>管理区分</label>
            </td>
            <td>
                <?= $this->AspitFood->select('kanriKubun0', [], ['class' => 'width-full', 'multiple' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kanriKubun1', ['id' => 'use_kanriKubun1', 'class' => 'use-check', 'data-selector' => '#kanriKubun1', 'checked' => false]) ?>
            </td>
            <td>
                <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kanriKubun2', ['id' => 'use_kanriKubun2', 'class' => 'use-check', 'data-selector' => '#kanriKubun2', 'checked' => false]) ?>
            </td>
            <td>
                <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kanriKubun3', ['id' => 'use_kanriKubun3', 'class' => 'use-check', 'data-selector' => '#kanriKubun3', 'checked' => false]) ?>
            </td>
            <td>
                <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
            </td>
            <td class="criteria-cell-label-search" id="employeeSearchContainer">
                <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('employee'); ?>
            </td>
            <td>
                <?= $this->AspitFood->text('employee', 8, ['class' => 'numeric-8']) ?>
                <span id="employeeName"></span>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_shiiresaki', ['id' => 'use_shiiresaki', 'class' => 'use-check', 'data-selector' => '#shiiresaki', 'checked' => true]) ?>
            </td>
            <td class="criteria-cell-label-search" id="shiiresakiSearchContainer">
                <label>仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => true]) ?>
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
                <?php if ($fcmode == FcMode::NORMAL): ?>
                    <?= $this->AspitFood->checkbox('use_shiiresakiAndDeliveryBumon', ['id' => 'use_shiiresakiAndDeliveryBumon', 'class' => 'use-check', 'data-selector' => '#shiiresakiAndDeliveryBumon', 'checked' => false]) ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label-search" id="shiiresakiAndDeliveryBumonSearchContainer">
                <label>仕入先＋配送部門<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('shiiresakiAndDeliveryBumon'); ?>
            </td>
            <td>
                <?php if ($fcmode == FcMode::NORMAL): ?>
                    <?= $this->AspitFood->select('shiiresakiAndDeliveryBumon', [], ['class' => 'width-full', 'size' => 4]) ?>
                <?php else: ?>
                    FCジー・FCザー・SVR時は無効
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?php if ($fcmode == FcMode::NORMAL): ?>
                    <?= $this->AspitFood->checkbox('use_hacchuBunrui', ['id' => 'use_hacchuBunrui', 'class' => 'use-check', 'data-selector' => '#hacchuBunrui', 'checked' => false]) ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                <label>発注分類</label>
            </td>
            <td>
                <?php if ($fcmode == FcMode::NORMAL): ?>
                    <?= $this->AspitFood->select('hacchuBunrui', [], ['class' => 'width-full', 'size' => 4]) ?>
                <?php else: ?>
                    FCジー・FCザー・SVR時は無効
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?php if ($fcmode == FcMode::NORMAL): ?>
                    <?= $this->AspitFood->checkbox('use_deliveryPattern', ['id' => 'use_deliveryPattern', 'class' => 'use-check', 'data-selector' => '#deliveryPattern', 'checked' => false]) ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                <label>配送パターン</label>
            </td>
            <td>
                <?php if ($fcmode == FcMode::NORMAL): ?>
                    <?= $this->AspitFood->select('deliveryPattern', [], ['class' => 'width-full', 'size' => 4]) ?>
                <?php else: ?>
                    FCジー・FCザー・SVR時は無効
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?php if ($fcmode == FcMode::SVR): ?>
                <?php else: ?>
                    <?= $this->AspitFood->checkbox('use_shokuzaiShoninRoute', ['id' => 'use_shokuzaiShoninRoute', 'class' => 'use-check', 'data-selector' => '#shokuzaiShoninRoute', 'checked' => false]) ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                <label>食材承認ルート</label>
            </td>
            <td>
                <?php if ($fcmode == FcMode::SVR): ?>
                    SVR時は無効
                <?php else: ?>
                    <?= $this->AspitFood->select('shokuzaiShoninRoute', [], ['class' => 'width-full', 'size' => 4]) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_shonintanto', ['id' => 'use_shonintanto', 'class' => 'use-check', 'data-selector' => '#shonintanto', 'checked' => false]) ?>
            </td>
            <td class="criteria-cell-label">
                <label>食材承認担当</label>
            </td>
            <td>
                <?= $this->AspitFood->select('shonintanto', [], ['class' => 'width-full', 'size' => 4]) ?>
            </td>
        </tr>
        <tr>
            <td class="table-cell-center">
                <?= $this->AspitFood->checkbox('use_kamoku', ['id' => 'use_kamoku', 'class' => 'use-check', 'data-selector' => '#kamoku', 'checked' => true]) ?>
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
        <tr>
            <td class="table-cell-center">
            </td>
            <td class="criteria-cell-label-search" id="userSearchContainer">
                <label>ユーザ<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('user'); ?>
            </td>
            <td>
                <?= $this->AspitFood->text('user', 4, ['class' => 'alphabet']) ?>
                <span id="userName"></span>
            </td>
        </tr>
        </tbody>
    </table>

    非共通部品のセレクトボックス・検索レイヤ作成例
    <table class="criteria-table">
        <tbody>
        <tr>
            <td class="criteria-cell-label-search" id="originalSearchContainer" style="width: 190px">
                <label>オリジナル<?= $this->AspitFood->loupeIcon(); ?></label>
            </td>
            <td>
                <?= $this->AspitFood->select('original', $originalList, ['class' => 'width-full', 'multiple' => true]) ?>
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
