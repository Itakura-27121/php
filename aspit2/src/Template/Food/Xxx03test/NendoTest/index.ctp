<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・Controllerで設定したView変数
 * @var               $testResult
 */
?>
<!--suppress HtmlUnknownTag -->
<h1>年度月度テスト</h1>

<hr>


<?php if (count($testResult) > 0): ?>

    <table border="2">
        <tr>
            <td>参考</td>
        </tr>
        <tr>
            <td>
                public function getGetsudo(string $date, string $shimeDay, string $getsudoFlag): string
            </td>
        </tr>
        <tr>
            <td>
                public function getGetsudoDate(string $getsudo, string $shimeDay, string $getsudoFlag): array
            </td>
        </tr>
        <tr>
            <td>
                public function getGetsudoDateByDate(string $date, string $shimeDay): array
            </td>
        </tr>
        <tr>
            <td>
                public function getNendoByDate(string $date, string $shimeMonth, string $shimeDay, string $nendoFlag,
                string $getsudoFlag): string
            </td>
        </tr>
        <tr>
            <td>
                public function getNendoByGetsudo(string $getsudo, string $shimeMonth, string $nendoFlag): string
            </td>
        </tr>
        <tr>
            <td>
                public function getNendoGetsudoByNendo(string $nendo, string $shimeMonth, string $nendoFlag): array
            </td>
        </tr>
        <tr>
            <td>
                public function getNendoDateByNendo(string $nendo, string $shimeMonth, string $shimeDay, string
                $nendoFlag, string $getsudoFlag): array
            </td>
        </tr>
    </table>

    <table border="2">
        <thead>
        <tr>
            <td>テスト</td>
            <td>関数</td>
            <td>パラメータ</td>
            <td>予想</td>
            <td>実行結果</td>
            <td>成否</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($testResult as $testData): ?>
            <tr>
                <td>
                    <?= h($testData['name']) ?>
                </td>
                <td>
                    <?= h($testData['type']) ?>
                </td>
                <td>
                    <?php if ($testData['type'] === 'getGetsudo'): ?>
                        ('<?= h($testData['date']) ?>', '<?= h($testData['shimeDay']) ?>', '<?= h($testData['getsudoFlag']) ?>')
                    <?php elseif ($testData['type'] === 'getGetsudoDate'): ?>
                        ('<?= h($testData['getsudo']) ?>', '<?= h($testData['shimeDay']) ?>', '<?= h($testData['getsudoFlag']) ?>')
                    <?php elseif ($testData['type'] === 'getGetsudoDateByDate'): ?>
                        ('<?= h($testData['date']) ?>', '<?= h($testData['shimeDay']) ?>')
                    <?php elseif ($testData['type'] === 'getNendoByDate'): ?>
                        ('<?= h($testData['date']) ?>', '<?= h($testData['shimeMonth']) ?>', '<?= h($testData['shimeDay']) ?>', '<?= h($testData['nendoFlag']) ?>', '<?= h($testData['getsudoFlag']) ?>')
                    <?php elseif ($testData['type'] === 'getNendoByGetsudo'): ?>
                        ('<?= h($testData['getsudo']) ?>', '<?= h($testData['shimeMonth']) ?>', '<?= h($testData['nendoFlag']) ?>')
                    <?php elseif ($testData['type'] === 'getNendoGetsudoByNendo'): ?>
                        ('<?= h($testData['nendo']) ?>', '<?= h($testData['shimeMonth']) ?>', '<?= h($testData['nendoFlag']) ?>')
                    <?php elseif ($testData['type'] === 'getNendoDateByNendo'): ?>
                        ('<?= h($testData['nendo']) ?>', '<?= h($testData['shimeMonth']) ?>', '<?= h($testData['shimeDay']) ?>', '<?= h($testData['nendoFlag']) ?>', '<?= h($testData['getsudoFlag']) ?>')
                    <?php endif; ?>
                </td>
                <td>
                    <?= h($testData['assume']) ?>
                </td>
                <td>
                    <?php if (is_array($testData['return'])): ?>
                        <?= h(implode('-', $testData['return'])) ?>
                    <?php else: ?>
                        <?= h($testData['return']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?= h($testData['result']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?= $this->Form->create(NULL, ['type' => 'post']); ?>
<table border="2">
    <tr>
        <td>関数</td>
        <td>
            <?= $this->AspitFood->radio('type', [
                'getGetsudo'           => 'getGetsudo',
                'getGetsudoDate'       => 'getGetsudoDate',
                'getGetsudoDateByDate' => 'getGetsudoDateByDate',
                'getNendoByDate'       => 'getNendoByDate',
                'getNendoByGetsudo'    => 'getNendoByGetsudo',
                'getNendoDateByNendo'  => 'getNendoDateByNendo',
            ], ['val' => 'getGetsudo']) ?>
        </td>
    </tr>
    <tr>
        <td>パラメータ</td>
        <td>
            <table>
                <tr>
                    <td>date</td>
                    <td>
                        <?= $this->AspitFood->text('nendo', 10, ['val' => date_create()->format('Y/m/d')]) ?>
                    </td>
                </tr>
                <tr>
                    <td>getsudo</td>
                    <td>
                        <?= $this->AspitFood->text('nendo', 7, ['val' => date_create()->format('Y/m')]) ?>
                    </td>
                </tr>
                <tr>
                    <td>nendo</td>
                    <td>
                        <?= $this->AspitFood->text('nendo', 4, ['val' => date_create()->format('Y')]) ?>
                    </td>
                </tr>
                <tr>
                    <td>shimeMonth</td>
                    <td>
                        <?= $this->AspitFood->numberselect('shimeMonth', range(1, 12), ['val' => '12']) ?>
                    </td>
                </tr>
                <tr>
                    <td>shimeDay</td>
                    <td>
                        <?php
                        $range = range(1, 28);
                        foreach ($range as $value) {
                            $value = (string)$value;
                            $shimeDayList[$value] = $value;
                        }
                        $shimeDayList[99] = '99';
                        ?>
                        <?= $this->AspitFood->select('shimeDay', $shimeDayList, ['val' => '99']) ?>
                    </td>
                </tr>
                <tr>
                    <td>nendoFlag</td>
                    <td>
                        <?= $this->AspitFood->radio('nendoFlag', ['0' => '開始年', '1' => '終了年',], ['val' => '0']) ?>
                    </td>
                </tr>
                <tr>
                    <td>getsudoFlag</td>
                    <td>
                        <?= $this->AspitFood->radio('getsudoFlag', ['0' => '開始月', '1' => '終了月',], ['val' => '0']) ?>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td>予想</td>
        <td>
            <label><input type="text" name="assume" maxlength="21" value=""></label>
        </td>
    </tr>
</table>
<?= $this->Form->end(); ?>

<hr>

<h1>日付操作関連テスト</h1>

<table border="10" width="1200px;">
    <tr>
        <th>日付</th>
        <th>$date->modify('-1 month')->format('Y/m/d')</th>
        <th>$date->modify('+1 month')->format('Y/m/d')</th>
        <th>$date->modify('first day of -1 month')->format('Y/m')</th>
        <th>$date->modify('first day of +1 month')->format('Y/m')</th>
        <th>DateTimeUtility::modifySameDay($date, '+1 month')->format('Y/m/d')</th>
    </tr>
    <?php $date = date_create_immutable('2018/01/28'); ?>
    <?php for ($idx = 0; $idx <= 4; $idx++): ?>
        <tr>
            <th><?= $date->format('Y/m/d') ?></th>
            <th><?= $date->modify('-1 month')->format('Y/m/d') ?></th>
            <th><?= $date->modify('+1 month')->format('Y/m/d') ?></th>
            <th><?= $date->modify('first day of -1 month')->format('Y/m') ?></th>
            <th><?= $date->modify('first day of +1 month')->format('Y/m') ?></th>
            <th><?= DateTimeUtility::modifySameDay($date->format('Y/m/d'), '+1 month')->format('Y/m/d') ?></th>
        </tr>
        <?php $date = $date->modify('+1 day'); ?>
    <?php endfor; ?>
</table>
<table border="10" width="1200px;">
    <tr>
        <th>日付</th>
        <th>$date->modify('-1 month')->format('Y/m/d')</th>
        <th>$date->modify('+1 month')->format('Y/m/d')</th>
        <th>$date->modify('first day of -1 month')->format('Y/m')</th>
        <th>$date->modify('first day of +1 month')->format('Y/m')</th>
        <th>DateTimeUtility::modifySameDay($date, '-1 month')->format('Y/m/d')</th>
    </tr>
    <?php $date = date_create_immutable('2018/03/28'); ?>
    <?php for ($idx = 0; $idx <= 4; $idx++): ?>
        <tr>
            <th><?= $date->format('Y/m/d') ?></th>
            <th><?= $date->modify('-1 month')->format('Y/m/d') ?></th>
            <th><?= $date->modify('+1 month')->format('Y/m/d') ?></th>
            <th><?= $date->modify('first day of -1 month')->format('Y/m') ?></th>
            <th><?= $date->modify('first day of +1 month')->format('Y/m') ?></th>
            <th><?= DateTimeUtility::modifySameDay($date->format('Y/m/d'), '-1 month')->format('Y/m/d') ?></th>
        </tr>
        <?php $date = $date->modify('+1 day'); ?>
    <?php endfor; ?>
</table>
<table border="10" width="1200px;">
    <tr>
        <th>日付</th>
        <th>$date->modify('-1 month')->format('Y/m/d')</th>
        <th>$date->modify('+1 month')->format('Y/m/d')</th>
        <th>$date->modify('first day of -1 month')->format('Y/m')</th>
        <th>$date->modify('first day of +1 month')->format('Y/m')</th>
        <th>DateTimeUtility::modifySameDay($date, '-1 month')->format('Y/m/d')</th>
        <th>DateTimeUtility::modifySameDay($date, '+1 month')->format('Y/m/d')</th>
    </tr>
    <?php $date = date_create_immutable('2018/04/01'); ?>
    <?php for ($idx = 0; $idx <= 61; $idx++): ?>
        <tr>
            <th><?= $date->format('Y/m/d') ?></th>
            <th><?= $date->modify('-1 month')->format('Y/m/d') ?></th>
            <th><?= $date->modify('+1 month')->format('Y/m/d') ?></th>
            <th><?= $date->modify('first day of -1 month')->format('Y/m') ?></th>
            <th><?= $date->modify('first day of +1 month')->format('Y/m') ?></th>
            <th><?= DateTimeUtility::modifySameDay($date->format('Y/m/d'), '-1 month')->format('Y/m/d') ?></th>
            <th><?= DateTimeUtility::modifySameDay($date->format('Y/m/d'), '+1 month')->format('Y/m/d') ?></th>
        </tr>
        <?php $date = $date->modify('+1 day'); ?>
    <?php endfor; ?>
</table>

<hr>

<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>
