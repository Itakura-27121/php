<?php
//インポート
use Cake\Core\Configure;

/**
 * CakePHPの死活確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @version Rev 19.10.24 新規作成 by 松尾
 */
?>

サーバ名：<?= h(Configure::read('Aspit.aliveName')) ?><br>
OK