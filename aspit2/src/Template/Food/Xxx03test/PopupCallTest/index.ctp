<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 */
$url = AspitPath::getBaseUrlOfPhp() . '/food/master/tmf431/index';
$width = 900;
$height = 600;
$parameters = [
    'hanseihinKubun'    => 0,
    'shokuzaiId'        => '',
    'kigyoCode'         => '',
    'kigyoShokuzaiCode' => '',
];
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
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
        <div class="title-main">ポップアップ呼び出しによるテスト用画面</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header">
        パラメータ
    </div>
    <div class="criteria-group-content">
        <?php $idx = 0; ?>
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    isGetOrPost
                </td>
                <td>
                    <?= $this->AspitFood->radio('isGetOrPost', ['GET', 'POST'], ['class' => 'isGetOrPost', 'value' => 0]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    url
                </td>
                <td>
                    <?= $this->AspitFood->text("url", 100, ['class' => 'width-full', 'value' => $url]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    width
                </td>
                <td>
                    <?= $this->AspitFood->text("width", 4, ['class' => 'width-full', 'value' => $width]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" colspan="2">
                    height
                </td>
                <td>
                    <?= $this->AspitFood->text("height", 4, ['class' => 'width-full', 'value' => $height]); ?>
                </td>
            </tr>
            <?php foreach ($parameters as $key => $value): ?>
                <?php $idx += 1; ?>
                <tr>
                    <td class="criteria-cell-label">
                        パラメータ<?= $idx ?>
                    </td>
                    <td class="criteria-cell-label">
                        <?= $this->AspitFood->text("param{$idx}", 10, ['class' => 'width-full', 'value' => $key]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text("param{$idx}value", 50, ['class' => 'width-full', 'value' => $value]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?= $this->AspitFood->hidden("maxIndex", ['value' => $idx]); ?>
    </div>
</div>


<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'popupForm', 'type' => 'post', 'target' => 'test', 'url' => $url]); ?>
<div id="popupParameters"></div>
<?= $this->AspitFood->formEnd(); ?>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionCall" class="request-action-button text-button">
        呼び出し
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>

<div id="resultContainer">
</div>

