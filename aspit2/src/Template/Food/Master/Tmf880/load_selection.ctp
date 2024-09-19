<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf880Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(臨時)」の設定対象選択画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";

//TODO ダミーデータ
$today = date_create_immutable('today');

//TODO 1:明細、2:一括設定レイヤ　定数にする？
$isLayer = $requestData['loadTypeFrom'] === '2' ? 1 : 0;

$selectionData = [];
for ($i = 0; $i < 3; $i++) {
    $data = [];
    $data['type'] = Tmf880Define::ROW_TYPE_EIGYOSHO;
    $data['code'] = $i;
    $data['name'] = ($i === 0) ? '全営業所' : "{$i}：営業所名＿$i";
    $selectionKey = str_pad('0', 8, '0', STR_PAD_LEFT)
        . str_pad((string)$i, 4, '0', STR_PAD_LEFT)
        . str_pad('0', 8, '0', STR_PAD_LEFT)
        . str_pad('0', 4, '0', STR_PAD_LEFT);
    $data['key'] = $selectionKey;
    $data['dataList'] = [];
    if (!$isLayer) {
        for ($j = 0; $j < rand(0, 3); $j++) {
            $tmp = [];
            $tmp['kubun'] = '休日';
            $tmp['kubunClass'] = 'exist-holiday';
            $tmp['nouhinDate'] = $today->modify('+' . ($i + 1) . ' day')->format(DateTimeUtility::DATE);
            $tmp['juchuDate'] = '';
            $tmp['targetDate'] = $tmp['nouhinDate'];
            $tmp['shimeTime'] = '';
            $tmp['haisouPattern'] = '基本配送';
            $tmp['key'] = Tmf880Define::OPERATION_HOLIDAY
                . $selectionKey
                . str_pad('0', 5, '0', STR_PAD_LEFT)
                . date_create_immutable($tmp['targetDate'])->format('Ymd');
            $data['dataList'][] = $tmp;
        }
    }
    for ($j = 0; $j < rand(1, 3); $j++) {
        $tmp = [];
        $tmp['type'] = Tmf880Define::ROW_TYPE_KIGYO;
        $tmp['trClass'] = 'selection-kigyo';
        $tmp['code'] = $i . $j;
        $tmp['name'] = $i . $j . "：企業名＿" . $i . $j;
        $selectionKey = str_pad('0', 8, '0', STR_PAD_LEFT)
            . str_pad((string)$i, 4, '0', STR_PAD_LEFT)
            . str_pad((string)$j, 8, '0', STR_PAD_LEFT)
            . str_pad('0', 4, '0', STR_PAD_LEFT);
        $tmp['key'] = $selectionKey;
        $data['dataList'][] = $tmp;
        if (!$isLayer) {
            for ($k = 0; $k < rand(1, 3); $k++) {
                $tmp = [];
                $tmp['kubun'] = '配送';
                $tmp['kubunClass'] = 'exist-haisou';
                $tmp['nouhinDate'] = $today->modify('+' . ($i + 1) . ' day')->format(DateTimeUtility::DATE);
                $tmp['juchuDate'] = $today->modify('+' . ($k + 1) . ' day')->format(DateTimeUtility::DATE);
                $tmp['targetDate'] = $tmp['nouhinDate'];
                $tmp['shimeTime'] = '16:00';
                $tmp['haisouPattern'] = '基本配送';
                $tmp['key'] = Tmf880Define::OPERATION_HAISOU
                    . $selectionKey
                    . str_pad('0', 5, '0', STR_PAD_LEFT)
                    . date_create_immutable($tmp['targetDate'])->format('Ymd');
                $data['dataList'][] = $tmp;
            }
        }
        for ($k = 0; $k < rand(1, 3); $k++) {
            $tmp = [];
            $tmp['type'] = Tmf880Define::ROW_TYPE_TENPO;
            $tmp['trClass'] = 'selection-tenpo';
            $tmp['code'] = $i . $j . $k;
            $tmp['name'] = $i . $j . $k . "：店舗名＿" . $i . $j . $k;
            $selectionKey = str_pad('0', 8, '0', STR_PAD_LEFT)
                . str_pad((string)$i, 4, '0', STR_PAD_LEFT)
                . str_pad((string)$j, 8, '0', STR_PAD_LEFT)
                . str_pad((string)$k, 4, '0', STR_PAD_LEFT);
            $tmp['key'] = $selectionKey;
            $data['dataList'][] = $tmp;
            if (!$isLayer) {
                for ($k = 0; $k < rand(0, 3); $k++) {
                    $tmp = [];
                    $tmp['kubun'] = '締時間';
                    $tmp['kubunClass'] = 'exist-shime-time';
                    $tmp['nouhinDate'] = '';
                    $tmp['juchuDate'] = $today->modify('+' . ($k + 1) . ' day')->format(DateTimeUtility::DATE);
                    $tmp['targetDate'] = $tmp['juchuDate'];
                    $tmp['shimeTime'] = '28:00(04:00)';
                    $tmp['haisouPattern'] = '基本配送';
                    $tmp['key'] = Tmf880Define::OPERATION_SHIME_TIME
                        . $selectionKey
                        . str_pad('0', 5, '0', STR_PAD_LEFT)
                        . date_create_immutable($tmp['targetDate'])->format('Ymd');
                    $data['dataList'][] = $tmp;
                }
            }
        }
    }
    $data['dataCount'] = count($data['dataList']);
    $selectionData[] = $data;
}

?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
    <table class="selection-table detail-table" _fixedhead="<?= $fixedHead; ?>">
        <?php if (!$isLayer): ?>
            <thead>
            <tr>
                <td class="check" colspan="2">選択</td>
                <td class="operation">設定区分</td>
                <td class="nouhin-date">日別(納品日)</td>
                <td class="juchu-date">受注日</td>
                <td class="shime-time">締時間</td>
                <td class="haisou-pattern">配送パターン名</td>
            </tr>
            </thead>
        <?php endif; ?>
        <tbody>
        <?php /* TODO ダミーデータをべた書き */ ?>
        <?php foreach ($selectionData as $key1 => $row1): ?>
            <tr>
                <td class="check selection-eigyosho">
                    <?= $this->AspitFood->checkbox('checkSelection[]', ['value' => $row1['key'], 'checked' => false]); ?>
                </td>
                <td class="name selection-eigyosho" colspan="6">
                    <?= h($row1['name']) ?>
                </td>
            </tr>
            <?php foreach ($row1['dataList'] as $key2 => $row2): ?>
                <tr>
                    <?php if ($key2 === 0): ?>
                        <td class="dummy selection-eigyosho" rowspan="<?= h($row1['dataCount']) ?>"></td>
                    <?php endif; ?>
                    <?php if (array_key_exists('type', $row2)): ?>
                        <td class="check <?= h($row2['trClass']) ?>">
                            <?= $this->AspitFood->checkbox('checkSelection[]', ['value' => $row2['key'], 'checked' => false]); ?>
                        </td>
                        <td class="name <?= h($row2['trClass']) ?>" colspan="5">
                            <?= h($row2['name']) ?>
                        </td>
                    <?php else: ?>
                        <td class="check">
                            <?= $this->AspitFood->checkbox('checkRow[]', ['value' => $row2['key'], 'checked' => false]); ?>
                            <input type="hidden" class="target-date"
                                   value="<?= h(date_create_immutable($row2['targetDate'])->format(DateTimeUtility::DATE)) ?>"/>
                        </td>
                        <td class="operation"><span class="<?= h($row2['kubunClass']) ?>"><?= h($row2['kubun']) ?></span></td>
                        <td class="nouhin-date"><?= h($row2['nouhinDate']) ?></td>
                        <td class="juchu-date"><?= h($row2['juchuDate']) ?></td>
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
