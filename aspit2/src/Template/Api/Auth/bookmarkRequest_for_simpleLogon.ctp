<?php
//インポート
use App\Common\Utility\AspitPath;
use App\Controller\Component\AspitAuthComponent;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 *
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $browserTitle
 *  * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $aspit_food_js
 */

/* 各遷移先PATH */
$helpPath = AspitPath::getBaseUrlOfAsp() . '/food/common_t/help/bookmark/設定方法pc.pdf';
$portalPath = AspitPath::getPortalUrl($_COOKIE[AspitAuthComponent::COOKIE_LOGON_PAGE_TYPE]);
$tmfk70Path = AspitPath::getBaseUrlOfAsp() . '/food/tm/tmfk70/default.asp'
?>
<!DOCTYPE html>
<html>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Language', 'content' => 'ja']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title>ASPIT<?= h($browserTitle) ?> - ショートカット</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css($aspit_food_css) . PHP_EOL ?>
    <?= $this->Html->css($category_css) . PHP_EOL ?>
</head>
<body>

<div id="mainAreaContainer">
    <div class="fixed" id="commandAnchor">
        <div class="flexbox-space-between" id="commandContainer">
            <ul class="flexbox-flex-start" id="commandAreaLeft">
            </ul>
            <ul class="flexbox-flex-end" id="commandAreaRight">
                <!--コマンドリスト（右側）-->
                <li id="commandBackToMenu" class="text-button command-button">戻る</li>
                <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
            </ul>
        </div>
    </div>
    <div id="requestContainer">
        <div id="titleArea">
            <!--タイトルコンテンツ-->
            <div class="flexbox-space-between">
                <div>
                    <div class="title-main">ASPIT<?= h($browserTitle) ?> - ショートカット</div>
                    <div class="title-sub"><?= h($browserTitle) ?>へのショートカットを作成できます</div>
                </div>
                <div class="flexbox-flex-end">
                </div>
            </div>
        </div>
    </div>

    <div style="margin: 20px 0 0 40px; font-size: 1.2em">
        この画面から<?= h($browserTitle) ?>画面へのショートカットを作成すると<br>
        パスワード入力のみでログオンできるようになり、ログオン後すぐに<?= h($browserTitle) ?>画面が表示されます。
    </div>

    <div class="flexbox-center">
        <div style="border: thick solid red; margin-top: 20px; padding: 15px;">
            <span style="font-size: 1.4em; font-weight: bold;">
                <?= h($browserTitle) ?>画面への簡単ログオン設定を行う場合は、<br>
                この画面のショートカットを作成してください。<br>
                <br>
                ショートカットの作成方法はこちら→<a href="<?= h($helpPath) ?>" target="help">＜設定方法＞</a>
            </span>
        </div>
    </div>
</div>

<form id="formPortalTop" action="<?= h($portalPath) ?>"
      method="GET" target="_parent" accept-charset="utf-8">
</form>
<form id="formBackToMenu" action="<?= h($tmfk70Path) ?>" method="GET"
      target="_parent"
      accept-charset="utf-8">
</form>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js') . PHP_EOL; ?>
<?php /*◆業務画面共通JS◆*/ ?>
<?= $this->Html->script($aspit_food_js) . PHP_EOL; ?>

</body>
</html>