<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 * ・コントローラーで設定したView変数
 * @var array   $stringList
 * @var array   $holidayList
 */
if (count($stringList) > 100) {
    $list = array_slice($stringList, 0, 100);
} else {
    $list = $stringList;
}
?>

<h1>負荷テスト</h1>

<div>
    <?php if ($stringList): ?>
        <table>
            <tbody>
            <?php foreach ($list as $string): ?>
                <tr>
                    <td style="border: 1px solid #cccccc;padding: 2px 5px;vertical-align: middle;color: white;background-color: #ea5c52;"><?= h($string) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (count($stringList) > 100): ?>
            データは<?= h(count($stringList)) ?>件ありましたが、表示は最大100件です。
        <?php endif; ?>
    <?php endif; ?>
</div>
<div>
    <?php if ($holidayList): ?>
        '2010/04/01'～'2017/03/31'の祝祭日は<?= h(count($holidayList)) ?>日ありました。<br>
        最初の日は'<?= h($holidayList[0]) ?>'でした。
    <?php endif; ?>
</div>

<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>
