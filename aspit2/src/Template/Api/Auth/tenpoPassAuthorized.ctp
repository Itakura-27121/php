<?php
//インポート
use App\View\AspitFoodView;

/**
 * 画面使用権限チェック用のパスワード入力画面
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・AspitAuthComponentで設定したView変数
 * @var string        $method
 * @var array         $requestData
 * @var string        $tenpo_pass_urlOfBackToMenu
 * @var string        $tenpo_pass_urlOfPortal
 * @var string        $tenpo_pass_css
 * @var string        $tenpo_pass_js
 * @var array         $tenpo_pass_jsParameters
 * ・BaseAspitFoodControllerで設定したView変数
 * @var bool          $isPopup
 * ・AspitFoodViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $category_css
 * @var string        $aspit_food_js
 * @version  Rev 18.11.28 No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村
 * @version Rev 20.8.12  No.33 【インテック様案件】メニュー刷新に伴うリダイレクト処理追加（s-982） メニュー遷移時のmethodをGETに変更 by 鈴木
 */
$tenpo_pass_css = $this->createCssPath($tenpo_pass_css, $this->getCssRevision($tenpo_pass_css));
$tenpo_pass_js = $this->createJsPath($tenpo_pass_js, $this->getJsRevision($tenpo_pass_js));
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
    <title>パスワード入力</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css($aspit_food_css) . PHP_EOL ?>
    <?= $this->Html->css($tenpo_pass_css) . PHP_EOL ?>
</head>
<body>

<div id="layerPasswordContainer" class="layer-container">
    <div id="backButtonContainer" class="flexbox-flex-end">
        <?php if ($isPopup): ?>
            <div id="actionClose" class="text-button">
                閉じる
            </div>
        <?php else: ?>
            <?php if ($tenpo_pass_urlOfBackToMenu): ?>
                <div id="actionBackToMenu" class="text-button">
                    メニューに戻る
                </div>
            <?php else: ?>
                <div id="actionBackToTop" class="text-button">
                    ＴＯＰに戻る
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div id="passwordMainContainer">
        <div id="passwordMainMessage">
            この機能を使用するにはパスワードを入力して認証を押下してください。
        </div>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'passwordForm', 'type' => 'post']); ?>
        <div id="passwordFormContainer" class="flexbox-space-between">
            <div id="passwordContainer">
                <label>
                    パスワード
                    <input type="password" id="password" name="password" maxlength="20">
                </label>
            </div>
            <div id="buttonContainer">
                <div id="actionAuthorizeTenpoPass" class="request-action-button text-button">
                    認証
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    </div>
</div>
<div id="layerPasswordBackground" class="layer-background"></div>

<form id="formBackToMenu" action="<?= h($tenpo_pass_urlOfBackToMenu) ?>" method="GET" target="_parent" accept-charset="utf-8">
    <?php
    /* URLクエリを含む場合、hiddenに値をセット */
    if(strpos($tenpo_pass_urlOfBackToMenu,'?') !== false){
        $arrQuery = explode('&', explode('?', $tenpo_pass_urlOfBackToMenu)[1]);
        foreach($arrQuery as $query) {
            if ($query == '') {
                continue;
            }
            $name  = explode('=', $query)[0];
            $value = explode('=', $query)[1];
    ?>
    <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php
        }
    }
    ?>
</form>
<form id="formPortalTop" action="<?= h($tenpo_pass_urlOfPortal) ?>" method="GET" target="_parent"
      accept-charset="utf-8">
</form>
<?php if ($method == 'GET'): ?>
    <form id="reloadForm" method="get" accept-charset="utf-8">
        <?php foreach ($requestData as $name => $value): ?>
            <?= $this->AspitFood->hidden($name, ['val' => $value]); ?>
        <?php endforeach; ?>
    </form>
<?php else: ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'reloadForm', 'type' => $method]); ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?= $this->AspitFood->hidden($name, ['val' => $value]); ?>
    <?php endforeach; ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>


<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js') . PHP_EOL; ?>
<?php /*◆業務画面共通JS◆*/ ?>
<?= $this->Html->script($aspit_food_js) . PHP_EOL; ?>
<?php /*◆<script>タグの作成処理（PHP混在部での変数設定）◆*/ ?>
<?= $this->AspitFood->makeScript($tenpo_pass_jsParameters); ?>
<?= $this->Html->script($tenpo_pass_js) . PHP_EOL; ?>
</body>
</html>