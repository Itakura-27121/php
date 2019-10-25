<?php
//インポート
use App\View\AppView;
use Cake\Cache\Cache;

/**
 * ・Viewクラス
 * @var AppView $this
 */

$data = Cache::read('CacheTest')
?>
<h1>CacheTest</h1>

<div>
    Cache::read('CacheTest')＝<?php var_dump($data) ?>
</div>

<h2>書き込む</h2>
<?= $this->Form->create(null) ?>
<?= /** @noinspection PhpUndefinedMethodInspection */
$this->Form->text('CacheTest', ['val' => 'テスト']) ?>
<?= $this->Form->submit('送信') ?>
<?= $this->Form->end() ?>

<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>
