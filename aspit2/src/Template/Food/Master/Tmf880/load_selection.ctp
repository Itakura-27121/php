<?php
//インポート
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
 * @var array         $selectionData
 * @var array         $shimeTimeList
 * @var array         $requestData
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

/**
 * 設定区分のクラスを返却する
 * @param string $operation 設定区分
 * @return string クラス名
 */
$getOperationClass = function (string $operation) {
    switch ($operation) {
        case Tmf880Define::OPERATION_HOLIDAY:
            return 'operation-holiday';
        case Tmf880Define::OPERATION_HAISOU:
            return 'operation-haisou';
        case Tmf880Define::OPERATION_SHIME_TIME:
            return 'operation-shime-time';
        default:
            return '';
    }
};

//システム日付(yyyy/MM/dd)
$today = date_create_immutable('today')->format(DateTimeUtility::DATE);
//明細表示用判定
$isLoadMeisai = $requestData['loadTypeFrom'] === Tmf880Define::LOAD_TYPE_MEISAI ? 1 : 0;
//ヘッダ固定のため、fixed_midashi.jsを利用
$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";
?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
    <table class="selection-table detail-table" _fixedhead="<?= $fixedHead; ?>">
        <?php if ($isLoadMeisai): ?>
            <thead>
            <tr>
                <td class="check" colspan="2">選択</td>
                <td class="operation">設定区分</td>
                <td class="nouhin-date">日別(納品日)</td>
                <td class="hacchu-date">
                    <span class="description">
                        受注日
                        <input type="hidden" class="id" value="description_hacchuDate">
                    </span>
                </td>
                <td class="shime-time">
                    <span class="description">
                        締時間
                        <input type="hidden" class="id" value="description_shimeTime">
                    </span>
                </td>
                <td class="haisou-pattern">配送パターン名</td>
            </tr>
            </thead>
        <?php endif; ?>
        <tbody>
        <?php foreach ($selectionData as $eigyoshoRow): ?>
            <tr>
                <td class="check selection-eigyosho">
                    <?php if ($requestData['kigyo'] == 0): ?>
                        <?= $this->AspitFood->checkbox('checkSelection[]', [
                            'value'      => $eigyoshoRow['key'],
                            'checked'    => in_array($eigyoshoRow['key'], $requestData['meisaiSelection']),
                            'data-name'  => $eigyoshoRow['text'],
                            'data-class' => 'selection-eigyosho',
                        ]); ?>
                    <?php endif; ?>
                </td>
                <td class="name selection-eigyosho" colspan="6">
                    <?= h($eigyoshoRow['text']) ?>
                </td>
            </tr>
            <?php foreach ($eigyoshoRow['rowList'] as $rowData): ?>
                <tr>
                    <td class="dummy selection-eigyosho"></td>
                    <td class="check">
                        <?php if ($rowData['対象日付'] >= $today): ?>
                            <?= $this->AspitFood->checkbox('checkRow[]', ['value' => $rowData['key'], 'checked' => false]); ?>
                        <?php endif; ?>
                        <input type="hidden" class="target-date" value="<?= h($rowData['対象日付']) ?>"/>
                    </td>
                    <td class="operation">
                        <span class="<?= h($getOperationClass($rowData['設定区分'])) ?>"><?= h($rowData['設定区分表示']) ?></span>
                    </td>
                    <td class="nouhin-date"><?= h($rowData['納品日']) ?></td>
                    <td class="hacchu-date"><?= h($rowData['発注日']) ?></td>
                    <td class="shime-time"><?= h($shimeTimeList[$rowData['締時間']]) ?></td>
                    <td class="haisou-pattern"><?= h($rowData['配送パターン名']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($eigyoshoRow['kigyoList'] as $kigyoRow): ?>
                <tr>
                    <td class="dummy selection-eigyosho"></td>
                    <td class="check selection-kigyo">
                        <?= $this->AspitFood->checkbox('checkSelection[]', [
                            'value'      => $kigyoRow['key'],
                            'checked'    => in_array($kigyoRow['key'], $requestData['meisaiSelection']),
                            'data-name'  => "{$eigyoshoRow['text']}　{$kigyoRow['text']}",
                            'data-class' => 'selection-kigyo',
                        ]); ?>
                    </td>
                    <td class="name selection-kigyo" colspan="5">
                        <?= h($kigyoRow['text']) ?>
                    </td>
                </tr>
                <?php foreach ($kigyoRow['rowList'] as $rowData): ?>
                    <tr>
                        <td class="dummy selection-eigyosho"></td>
                        <td class="check">
                            <?php if ($rowData['対象日付'] >= $today): ?>
                                <?= $this->AspitFood->checkbox('checkRow[]', ['value' => $rowData['key'], 'checked' => false]); ?>
                            <?php endif; ?>
                            <input type="hidden" class="target-date" value="<?= h($rowData['対象日付']) ?>"/>
                        </td>
                        <td class="operation">
                            <span class="<?= h($getOperationClass($rowData['設定区分'])) ?>"><?= h($rowData['設定区分表示']) ?></span>
                        </td>
                        <td class="nouhin-date"><?= h($rowData['納品日']) ?></td>
                        <td class="hacchu-date"><?= h($rowData['発注日']) ?></td>
                        <td class="shime-time"><?= h($shimeTimeList[$rowData['締時間']]) ?></td>
                        <td class="haisou-pattern"><?= h($rowData['配送パターン名']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($kigyoRow['tenpoList'] as $tenpoRow): ?>
                    <tr>
                        <td class="dummy selection-eigyosho"></td>
                        <td class="check selection-tenpo">
                            <?= $this->AspitFood->checkbox('checkSelection[]', [
                                'value'      => $tenpoRow['key'],
                                'checked'    => in_array($tenpoRow['key'], $requestData['meisaiSelection']),
                                'data-name'  => "{$eigyoshoRow['text']}　{$kigyoRow['text']}　{$tenpoRow['text']}",
                                'data-class' => 'selection-tenpo',
                            ]); ?>
                        </td>
                        <td class="name selection-tenpo" colspan="5">
                            <?= h($tenpoRow['text']) ?>
                        </td>
                    </tr>
                    <?php foreach ($tenpoRow['rowList'] as $rowData): ?>
                        <tr>
                            <td class="dummy selection-eigyosho"></td>
                            <td class="check">
                                <?php if ($rowData['対象日付'] >= $today): ?>
                                    <?= $this->AspitFood->checkbox('checkRow[]', ['value' => $rowData['key'], 'checked' => false]); ?>
                                <?php endif; ?>
                                <input type="hidden" class="target-date" value="<?= h($rowData['対象日付']) ?>"/>
                            </td>
                            <td class="operation">
                                <span class="<?= h($getOperationClass($rowData['設定区分'])) ?>"><?= h($rowData['設定区分表示']) ?></span>
                            </td>
                            <td class="nouhin-date"><?= h($rowData['納品日']) ?></td>
                            <td class="hacchu-date"><?= h($rowData['発注日']) ?></td>
                            <td class="shime-time"><?= h($shimeTimeList[$rowData['締時間']]) ?></td>
                            <td class="haisou-pattern"><?= h($rowData['配送パターン名']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<input type="hidden" class="result-code" value="<?= h($resultCode) ?>"/>
