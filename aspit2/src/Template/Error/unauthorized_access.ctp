<?php
//インポート
use App\Common\Exception\UnauthorizedAccessException;
use App\View\AppView;

//Viewクラス
/**
 * @var AppView $this
 */
//コントローラーで設定したView変数
/**
 * @var string                      $message HTTPエラーメッセージ
 * @var string                      $url     リクエストURL
 * @var UnauthorizedAccessException $error   発生した例外
 * @var int                         $code    エラーコード（400～506）
 * @version Rev 20.8.12  No.33 【インテック様案件】メニュー刷新に伴うリダイレクト処理追加（s-982） メニュー遷移時のmethodをGETに変更 by 鈴木
 */
$this->layout = 'default';
$actionUrl = $error->getActionUrl();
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
    <title>使用不可画面呼出エラー</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
</head>
<body class="error">
<div class="error" id="error_main">
    <div class="error" id="error_message">
        現在のログオンユーザではご利用できません。
    </div>
    <?php if ($actionUrl): ?>
        <div class="error">
            <form class="error" action="<?= h($actionUrl); ?>" method="GET">
                <input type="submit" value="メニューへ戻る" class="error_button">
                <?php
                /* URLクエリを含む場合、hiddenに値をセット */
                if(strpos($actionUrl,'?') !== false){
                    $arrQuery = explode('&', explode('?', $actionUrl)[1]);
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
