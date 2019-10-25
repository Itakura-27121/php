<?php
//インポート
use App\Common\Exception\SessionTimeoutException;
use App\View\AppView;

//Viewクラス
/**
 * @var AppView $this
 */
//コントローラーで設定したView変数
/**
 * @var string                  $message HTTPエラーメッセージ
 * @var string                  $url     リクエストURL
 * @var SessionTimeoutException $error   発生した例外
 * @var int                     $code    エラーコード（400～506）
 */
$this->layout = 'default';
$actionUrl = '';
try {
    if ($error instanceof SessionTimeoutException) {
        $actionUrl = $error->getActionUrl();
    }
} catch (Exception $ignore) {
}
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・ファビコン指定
 * ・ブラウザタイトル設定
 * ・CSS設定
 *   ・全画面共通CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
    <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>
    <?php if ($this->request->is('mobile')): ?>
        <?= $this->Html->meta('viewport', 'width=device-width, initial-scale=1') . PHP_EOL ?>
    <?php endif; ?>
    <title>セッションタイムアウト</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
</head>
<body class="error">
<div class="error" id="error_main">
    <div class="error" id="error_message">
        セッションは30分間何も操作しなければ切断されます。<?= lfToBr(h($actionUrl ? "\nお手数ですが、再度ログオンをお願い致します。" : '')) ?>
    </div>
    <?php if ($actionUrl): ?>
        <div class="error">
            <form class="error" action="<?= h($actionUrl); ?>" method="get">
                <input type="submit" value="ログオン画面へ" class="error_button">
            </form>
        </div>
    <?php else: ?>
        <div class="error">
            <input type="button" value="画面を閉じる" class="error_button" onclick="top.window.close();">
        </div>
    <?php endif; ?>
</div>
<script type="text/javascript" language="JavaScript">
    history.forward();
</script>
</body>
</html>
<!--__ASPIT_CUSTOM_ERROR__-->
