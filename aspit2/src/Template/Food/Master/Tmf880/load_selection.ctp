<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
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

//TODO ダミーデータ
$isLayer = false;
$today = date_create_immutable('today');
$selectionData = [];
for ($i = 0; $i < 6; $i++) {
    $data = [];
    $data['type'] = 1;
    $data['code'] = $i;
    $data['name'] = ($i === 0) ? '全営業所' : "{$i}：営業所名＿$i";
    $data['dataList'] = [];
    if (!$isLayer) {
        for ($j = 0; $j < rand(0, 5); $j++) {
            $tmp = [];
            $tmp['kubun'] = '休日';
            $tmp['kubunClass'] = 'exist-holiday';
            $tmp['targetDate'] = $today->modify('+' . ($i + 1) . ' day')->format(DateTimeUtility::DATE);
            $tmp['juchuDate'] = '';
            $tmp['shimeTime'] = '';
            $tmp['haisouPattern'] = '基本配送';
            $data['dataList'][] = $tmp;
        }
    }
    for ($j = 0; $j < rand(1, 5); $j++) {
        $tmp = [];
        $tmp['type'] = 2;
        $tmp['trClass'] = 'select-kigyo';
        $tmp['code'] = $i . $j;
        $tmp['name'] = $i . $j . "：企業名＿" . $i . $j;
        $data['dataList'][] = $tmp;
        if (!$isLayer) {
            for ($k = 0; $k < rand(1, 3); $k++) {
                $tmp = [];
                $tmp['kubun'] = '配送';
                $tmp['kubunClass'] = 'exist-haisou';
                $tmp['targetDate'] = $today->modify('+' . ($i + 1) . ' day')->format(DateTimeUtility::DATE);
                $tmp['juchuDate'] = $today->modify('+' . ($k + 1) . ' day')->format(DateTimeUtility::DATE);
                $tmp['shimeTime'] = '16:00';
                $tmp['haisouPattern'] = '基本配送';
                $data['dataList'][] = $tmp;
            }
        }
        for ($k = 0; $k < rand(1, 3); $k++) {
            $tmp = [];
            $tmp['type'] = 3;
            $tmp['trClass'] = 'select-tenpo';
            $tmp['code'] = $i . $j . $k;
            $tmp['name'] = $i . $j . $k . "：店舗名＿" . $i . $j . $k;
            $data['dataList'][] = $tmp;
            if (!$isLayer) {
                for ($k = 0; $k < rand(0, 3); $k++) {
                    $tmp = [];
                    $tmp['kubun'] = '締時間';
                    $tmp['kubunClass'] = 'exist-shime-time';
                    $tmp['targetDate'] = '';
                    $tmp['juchuDate'] = $today->modify('+' . ($k + 1) . ' day')->format(DateTimeUtility::DATE);
                    $tmp['shimeTime'] = '28:00(04:00)';
                    $tmp['haisouPattern'] = '基本配送';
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
    <table class="selection-table detail-table">
        <?php if (!$isLayer): ?>
            <thead>
            <tr>
                <td class="check" colspan="2">選択</td>
                <td class="kubun">設定区分</td>
                <td class="target-date">日別(納品日)</td>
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
                <td class="check select-eigyosho">
                    <label>
                        <?= $this->AspitFood->checkbox('checkSelection', ['checked' => false]); ?>
                    </label>
                </td>
                <td class="name select-eigyosho" colspan="6">
                    <?= h($row1['name']) ?>
                </td>
            </tr>
            <?php foreach ($row1['dataList'] as $key2 => $row2): ?>
                <tr>
                    <?php if ($key2 === 0): ?>
                        <td class="dummy select-eigyosho" rowspan="<?= h($row1['dataCount']) ?>"></td>
                    <?php endif; ?>
                    <?php if (array_key_exists('type', $row2)): ?>
                        <td class="check <?= h($row2['trClass']) ?>">
                            <label>
                                <?= $this->AspitFood->checkbox('checkSelection', ['checked' => false]); ?>
                            </label>
                        </td>
                        <td class="name <?= h($row2['trClass']) ?>" colspan="5">
                            <?= h($row2['name']) ?>
                        </td>
                    <?php else: ?>
                        <td class="check">
                            <label>
                                <?= $this->AspitFood->checkbox('checkSelection', ['checked' => false]); ?>
                            </label>
                        </td>
                        <td class="kubun"><span class="<?= h($row2['kubunClass']) ?>"><?= h($row2['kubun']) ?></span></td>
                        <td class="target-date"><?= h($row2['targetDate']) ?></td>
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
<?php /* TODO 呼び出し元：loadType（1:明細、2:一括設定レイヤ）  */ ?>
<input type="hidden" id="resultCode_loadSelection_<?= h($requestData['loadType']) ?>" value="<?= h($resultCode) ?>"/>
