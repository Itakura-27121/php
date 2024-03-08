<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 */

$session = $this->request->session();
$sessionData = $session->read();
?>
セッション情報のダンプ
<pre>
<?php var_dump($sessionData); ?>
</pre>

サーバー情報のダンプ
<pre>
<?php var_dump($_SERVER); ?>
</pre>

