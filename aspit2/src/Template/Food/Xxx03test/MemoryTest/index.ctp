<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 */
?>
<ul style="border: #7CFF46 2px solid;padding: 10px 40px; font-size: 16pt">
    <li>
        <?= $this->Html->link('テスト１', ['action' => 'test1']); ?>：小さなクラスをnewする
    </li>
    <li>
        <?= $this->Html->link('テスト２', ['action' => 'test2']); ?>：トレイト100個をインポートしたクラスをnewする
    </li>
</ul>




<div style="margin-top: 30px">
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => 'top', 'action' => 'index', 'prefix' => 'portal']); ?>
</div>
