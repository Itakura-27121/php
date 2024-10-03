<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmfb80Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(臨時)」の設定対象選択画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

//TODO ダミーデータ
$isLayer = false;
$today = date_create_immutable('today');
$selectionData = [];
for ($i = 0; $i < 6; $i++) {
    $data = [];
    $data['type'] = 1;
    $data['code'] = $i;
    $data['name'] = ($i === 0) ? '全地区' : "{$i}：地区名＿$i";
    $data['dataList'] = [];
    if (!$isLayer) {
        for ($j = 0; $j < rand(0, 5); $j++) {
            $tmp = [];
            $tmp['kubun'] = '休日';
            $tmp['kubunClass'] = 'operation-holiday';
            $tmp['targetDate'] = $today->modify('+' . ($i + 1) . ' day')->format(DateTimeUtility::DATE);
            $tmp['hacchuDate'] = '';
            $tmp['shimeTime'] = '';
            $tmp['haisouPattern'] = '基本配送';
            $data['dataList'][] = $tmp;
        }
    }
    for ($k = 0; $k < rand(1, 3); $k++) {
        $tmp = [];
        $tmp['type'] = 3;
        $tmp['trClass'] = 'selection-tenpo';
        $tmp['code'] = $i . $k;
        $tmp['name'] = $i . $k . "：店舗名＿" . $i . $k;
        $data['dataList'][] = $tmp;
        if (!$isLayer) {
            for ($k = 0; $k < rand(0, 3); $k++) {
                $tmp = [];
                $tmp['kubun'] = '締時間';
                $tmp['kubunClass'] = 'operation-shime-time';
                $tmp['targetDate'] = '';
                $tmp['hacchuDate'] = $today->modify('+' . ($k + 1) . ' day')->format(DateTimeUtility::DATE);
                $tmp['shimeTime'] = '28:00(04:00)';
                $tmp['haisouPattern'] = '基本配送';
                $data['dataList'][] = $tmp;
            }
        }
    }
    $data['dataCount'] = count($data['dataList']);
    $selectionData[] = $data;
}

//ヘッダ固定のため、fixed_midashi.jsを利用
$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";
?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
    <table class="selection-table detail-table" _fixedhead="<?= $fixedHead; ?>">
        <?php if ($requestData['loadTypeFrom'] === Tmfb80Define::LOAD_TYPE_MEISAI): ?>
            <thead>
            <tr>
                <td class="check" colspan="2">選択</td>
                <td class="operation">設定区分</td>
                <td class="nouhin-date">日別(納品日)</td>
                <td class="hacchu-date">発注日</td>
                <td class="shime-time">締時間</td>
                <td class="haisou-pattern">配送パターン名</td>
            </tr>
            </thead>
        <?php endif; ?>
        <tbody>
        <?php /* TODO ダミーデータをべた書き */ ?>
        <?php foreach ($selectionData as $key1 => $row1): ?>
            <tr>
                <td class="check selection-chiku">
                    <label>
                        <?= $this->AspitFood->checkbox('checkSelection[]', [
                            'checked'    => false,
                            'data-name'  => $row1['name'],
                            'data-class' => 'selection-chiku',
                        ]); ?>
                    </label>
                </td>
                <td class="name selection-chiku" colspan="6">
                    <?= h($row1['name']) ?>
                </td>
            </tr>
            <?php foreach ($row1['dataList'] as $key2 => $row2): ?>
                <tr>
                    <?php if (array_key_exists('type', $row2)): ?>
                        <td class="dummy selection-chiku"></td>
                        <td class="check <?= h($row2['trClass']) ?>">
                            <label>
                                <?= $this->AspitFood->checkbox('checkSelection[]', [
                                    'checked'    => false,
                                    'data-name'  => $row2['name'],
                                    'data-class' => 'selection-tenpo',
                                ]); ?>
                            </label>
                        </td>
                        <td class="name <?= h($row2['trClass']) ?>" colspan="5">
                            <?= h($row2['name']) ?>
                        </td>
                    <?php else: ?>
                        <td class="dummy selection-chiku"></td>
                        <td class="check <?= h($row2['trClass']) ?>">
                            <?= $this->AspitFood->checkbox('checkRow[]', ['checked' => false]); ?>
                            <input type="hidden" class="target-date" value="<?= h($row2['targetDate']) ?>"/>
                        </td>
                        <td class="operation">
                            <span class="<?= h($row2['kubunClass']) ?>"><?= h($row2['kubun']) ?></span>
                        </td>
                        <td class="nouhin-date"><?= h($row2['targetDate']) ?></td>
                        <td class="hacchu-date"><?= h($row2['hacchuDate']) ?></td>
                        <td class="shime-time"><?= h($row2['shimeTime']) ?></td>
                        <td class="haisou-pattern"><?= h($row2['haisouPattern']) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<input type="hidden" class="result-code" value="<?= h($resultCode) ?>"/>
