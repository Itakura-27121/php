<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView   $this
 * ・Controllerで設定したView変数
 * @var           $resultList
 */
?>
<!--suppress HtmlUnknownTag -->
<h1>国分機能用接続の実験用</h1>

<hr>

<h2>国分機能用DBからデータ取得</h2>

<code>
<pre>
SELECT
 [仕入先CD]
,[会計単位]
,[会計単位名]
,[予備エリア１]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [UM_K会計単位マスタ]
 WHERE [仕入先CD] = 10102905
</pre>
</code>


<table border="1">
<tr>
    <td>仕入先CD</td>
    <td>会計単位</td>
    <td>会計単位名</td>
    <td>予備エリア１</td>
    <td>ﾕｰｻﾞID</td>
    <td>更新日付</td>
</tr>
<?php foreach ($resultList as $row): ?>
<tr>
    <td><?= h($row['仕入先CD']) ?></td>
    <td><?= h($row['会計単位']) ?></td>
    <td><?= h($row['会計単位名']) ?></td>
    <td><?= h($row['予備エリア１']) ?></td>
    <td><?= h($row['ﾕｰｻﾞID']) ?></td>
    <td><?= h($row['更新日付']) ?></td>
</tr>
<?php endforeach; ?>
</table>

<hr>

<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>
