<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 * ・コントローラーで設定したView変数
 * @var int $memoryUsageBefore
 * @var int $memoryUsageAfter
 * @var int $memoryUsageDiff
 */
?>
<!--suppress SpellCheckingInspection -->
<ul style="border: #7CFF46 2px solid;padding: 10px 40px; font-size: 16pt">
    <li>
        <?= $this->Html->link('テスト１', ['action' => 'test1']); ?>：小さなクラスをnewする
    </li>
    <li>
        <?= $this->Html->link('テスト２', ['action' => 'test2']); ?>：トレイト100個をインポートしたクラスをnewする
    </li>
</ul>

<ul style="border: #9dfff2 2px solid;padding: 10px 40px; font-size: 16pt; margin-top: 30px;">
    <li>
        $memoryUsageAfter＝<?= $memoryUsageBefore ?>byte
    </li>
    <li>
        $memoryUsageAfter＝<?= $memoryUsageAfter ?>byte
    </li>
    <li>
        $memoryUsageDiff＝<?= $memoryUsageDiff ?>byte
    </li>
</ul>

<div style="margin-top: 30px">
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => 'top', 'action' => 'index', 'prefix' => 'portal']); ?>
</div>
