<?php

use App\View\AspitFoodView;

/**
 * Aspit業務画面のレイアウトCTPファイル
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $urlOfPortal
 * @var string        $urlOfGlobalMenu
 * @var string        $urlOfLocalMenu
 * @var string        $programId
 * @var string        $browserTitle
 * @var string        $fcmode
 * @var array         $jsParameters
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $aspit_food_theme_css
 * @var string        $category_css
 * @var string        $program_css
 * @var string        $program_theme_css
 * @var string        $message_js
 * @var string        $aspit_food_js
 * @var string        $program_js
 *
 * @version Rev 18.1.15  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version Rev 18.4.26  No.17_001 勤怠大改修PJ（s-682） 数値入力部品の追加 by 吉村
 * @version Rev 18.8.3   chromeの翻訳メッセージ制御 by 鈴木
 * @version Rev 19.1.30  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 外部ライブラリ対応等 by 吉村
 * @version Rev 19.2.25  No.17_088 勤怠大改修PJ_2次（s-682） $aspit_food_theme_css・$program_theme_css を追加 by 吉村
 * @version Rev 19.5.16  No.18_015 軽減税率対応(s-57) formDownloadPdfを追加 by 吉村
 * @version Rev 20.8.12  No.33 【インテック様案件】メニュー刷新に伴うリダイレクト処理追加（s-982） メニュー遷移時のmethodをGETに変更 by 鈴木
 * @version Rev 24.9.13  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 吉村
 */
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・言語を日本語指定（chromeの翻訳メッセージ制御）
 * ・電話番号検出無効
 * ・ブラウザタイトル設定
 * ・CSS設定
 *   ・全画面共通CSS
 *   ・業務画面共通CSS
 *   ・業務カテゴリCSS
 *   ・画面固有CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Language', 'content' => 'ja']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title><?= h($browserTitle); ?></title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css($aspit_food_css) . PHP_EOL ?>
    <?php if ($aspit_food_theme_css): ?>
        <?= $this->Html->css($aspit_food_theme_css) . PHP_EOL ?>
    <?php endif; ?>
    <?= $this->Html->css($category_css) . PHP_EOL ?>
    <?= $this->Html->css($program_css) . PHP_EOL ?>
    <?php if ($program_theme_css): ?>
        <?= $this->Html->css($program_theme_css) . PHP_EOL ?>
    <?php endif; ?>
</head>
<?php
/*
 * <body>には以下の通り設定
 * ・グローバルメニュー<div>
 * ・ローカルメニュー<div>
 * ・メイン領域の外枠<div>
 *   ・コマンド領域<ul>
 *   ・リクエスト領域の外枠<div>
 *     ・タイトル領域<div>
 *     ・抽出条件領域<div>
 *     ・要求部その他
 *   ・画面固有の残り（結果表示領域）
 * ・JavaScript
 *   ・ライブラリJS
 *   ・画面固有JS
 */
?>
<body>

<?php if ($urlOfGlobalMenu): /*◆◆◆ グローバルメニュー(当面非表示) ◆◆◆*/ ?>
    <div id="headGlobalMenuContainer">
        <iframe id="headGlobalMenu" name="headGlobalMenu" src="<?= $urlOfGlobalMenu ?>"></iframe>
    </div>
<?php endif; ?>
<?php if ($urlOfLocalMenu): /*◆◆◆ ローカルメニュー(当面非表示) ◆◆◆*/ ?>
    <div id="headLocalMenuContainer">
        <iframe id="headLocalMenu" name="headLocalMenu" src="<?= $urlOfLocalMenu ?>"></iframe>
    </div>
<?php endif; ?>
<?php /*◆◆◆ メイン領域の外枠開始 ◆◆◆*/ ?>
<div id="mainAreaContainer">
    <div id="commandAnchor">
        <div id="commandContainer" class="flexbox-space-between">
            <ul id="commandAreaLeft" class="flexbox-flex-start">
                <?= $this->fetch('commandListLeft') ?>
            </ul>
            <ul id="commandAreaRight" class="flexbox-flex-end">
                <?= $this->fetch('commandListRight') ?>
            </ul>
        </div>
    </div>
    <div id="requestContainer">
        <div id="titleArea">
            <?= $this->fetch('titleContents') ?>
        </div>
        <div id="criteriaArea">
            <?= $this->fetch('criteriaContents') ?>
        </div>
        <div id="requestAdditionContainer">
            <?= $this->fetch('requestAdditionContents') ?>
        </div>
    </div>
    <?= $this->fetch('content') ?>
</div>
<?php /*◆◆◆ メイン領域の外枠終了 ◆◆◆*/ ?>


<?php /*▼▼▼ レイヤ用領域 ▼▼▼*/ ?>
<?= $this->AspitFood->pageTop() . PHP_EOL; ?>
<?= $this->Html->image('icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) . PHP_EOL; ?>
<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
<div id="layerCalenderContainer" class="layer-container"><?= $this->element('layerCalender') ?></div>
<div id="layerInputNumberContainer" class="layer-container"><?= $this->element('layerInputNumber') ?></div>
<div id="layerLoadingWaitBackground" class="layer-background"></div>
<div id="layerLevel3Background" class="layer-background"></div>
<div id="layerLevel2Background" class="layer-background"></div>
<div id="layerLevel1Background" class="layer-background"></div>
<div id="layerDescriptions">
    <?= $this->fetch('descriptions') ?>
</div>
<?php /*◆◆◆ レイヤ用領域の終了 ◆◆◆*/ ?>

<?php /*▼▼▼ Form ▼▼▼*/ ?>
<form id="formBackToMenu" action="<?= h($urlOfBackToMenu) ?>" method="GET" target="_parent" accept-charset="utf-8">
    <?php
    /* URLクエリを含む場合、hiddenに値をセット */
    if (strpos($urlOfBackToMenu, '?') !== false) {
        $arrQuery = explode('&', explode('?', $urlOfBackToMenu)[1]);
        foreach ($arrQuery as $query) {
            if ($query == '') {
                continue;
            }
            $name = explode('=', $query)[0];
            $value = explode('=', $query)[1];
            ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php
        }
    }
    ?>
</form>
<form id="formPortalTop" action="<?= h($urlOfPortal) ?>" method="GET" target="_parent" accept-charset="utf-8">
</form>
<?= $this->Form->create(null, ['id' => 'formSelectbox', 'url' => '/food/api/selectbox/getList', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'formSearchLayer', 'url' => '/food/api/searchlayer/index', 'type' => 'post']); ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'formConfigurePdfLayer', 'url' => '/food/api/configurePdf/index', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('programId', ['val' => $programId]); ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'formDownloadPdf', 'url' => '/food/api/pdf/downloadFile', 'type' => 'post']); ?>
<input type="hidden" name="shoriId" value=""/>
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>"/>
<input type="hidden" name="programId" value="<?= h($programId) ?>"/>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'formAspitFood']); ?>
<?= $this->Form->end(); ?>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/decimal-7.1.1.min.js') . PHP_EOL; ?>
<?= $this->Html->script('https://view.fullstar10.com/js/review.js') . PHP_EOL; ?>
<?= $this->Html->script(get_holidays_aspit_js_lib()) . PHP_EOL; ?>
<?php
/*◆追加の外部JSライブラリ◆*/
foreach ($this->getExtJsLibPathList() as $path):
    echo $this->Html->script($path) . PHP_EOL;
endforeach;
?>
<?php /*◆業務画面共通JS◆*/ ?>
<?= $this->Html->script($aspit_food_js) . PHP_EOL; ?>
<?= $this->Html->script($message_js) . PHP_EOL; ?>
<?php
/*◆モジュール部品JS◆*/
foreach ($this->getModuleJsPathList() as $path):
    echo $this->Html->script($this->createJsPath($path, $this->getJsRevision($path))) . PHP_EOL;
endforeach;
/*◆検索レイヤ用のJS◆*/
foreach ($this->getSearchLayerJsPathList() as $path):
    echo $this->Html->script($this->createJsPath($path, $this->getJsRevision($path))) . PHP_EOL;
endforeach;
?>
<?php /*◆<script>タグの作成処理（PHP混在部での変数設定）◆*/ ?>
<?= $this->AspitFood->makeScript($jsParameters); ?>
<?php /*◆画面固有JS◆*/ ?>
<?= $this->Html->script($program_js) . PHP_EOL; ?>

</body>
</html>
