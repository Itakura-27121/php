<?php
//インポート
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
 * @var array         $selectionData
 * @var array         $shimeTimeList
 * @var array         $requestData
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

/**
 * 設定区分のクラスを返却する
 * @param string $operation 設定区分
 * @return string クラス名
 */
$getOperationClass = function (string $operation) {
    switch ($operation) {
        case Tmfb80Define::OPERATION_HOLIDAY:
            return 'operation-holiday';
        case Tmfb80Define::OPERATION_HAISOU:
            return 'operation-haisou';
        case Tmfb80Define::OPERATION_SHIME_TIME:
            return 'operation-shime-time';
        default:
            return '';
    }
};
//システム日付(yyyy/MM/dd)
$today = date_create_immutable('today')->format(DateTimeUtility::DATE);
//明細表示用判定
$isLoadMeisai = $requestData['loadTypeFrom'] === Tmfb80Define::LOAD_TYPE_MEISAI ? 1 : 0;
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
                <td class="hacchu-date description">
                    発注日
                    <input type="hidden" class="id" value="description_hacchuDate">
                </td>
                <td class="shime-time description">
                    締時間
                    <input type="hidden" class="id" value="description_shimeTime">
                </td>
                <td class="haisou-pattern">配送パターン名</td>
            </tr>
            </thead>
        <?php endif; ?>
        <tbody>
        <?php foreach ($selectionData as $chikuRow): ?>
            <tr>
                <td class="check selection-chiku">
                    <?php if ($chikuRow['isNormalSetting']): ?>
                    <?= $this->AspitFood->checkbox('checkSelection[]', [
                        'value'      => $chikuRow['key'],
                        'checked'    => in_array($chikuRow['key'], $requestData['meisaiSelection']),
                        'data-name'  => $chikuRow['text'],
                        'data-class' => 'selection-chiku',
                    ]); ?>
                    <?php endif; ?>
                </td>
                <td class="name selection-chiku" colspan="6">
                    <?= h($chikuRow['text']) ?>
                </td>
            </tr>
            <?php foreach ($chikuRow['rowList'] as $rowData): ?>
                <tr>
                    <td class="dummy selection-chiku"></td>
                    <td class="check">
                        <?php if ($rowData['対象日付'] >= $today && $rowData['isNormalSetting']): ?>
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
            <?php foreach ($chikuRow['tenpoList'] as $tenpoRow): ?>
                <tr>
                    <td class="dummy selection-chiku"></td>
                    <td class="check selection-tenpo">
                        <?php if ($tenpoRow['isNormalSetting']): ?>
                        <?= $this->AspitFood->checkbox('checkSelection[]', [
                            'value'      => $tenpoRow['key'],
                            'checked'    => in_array($tenpoRow['key'], $requestData['meisaiSelection']),
                            'data-name'  => "{$chikuRow['text']}　{$tenpoRow['text']}",
                            'data-class' => 'selection-tenpo',
                        ]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="name selection-tenpo" colspan="5">
                        <?= h($tenpoRow['text']) ?>
                    </td>
                </tr>
                <?php foreach ($tenpoRow['rowList'] as $rowData): ?>
                    <tr>
                        <td class="dummy selection-chiku"></td>
                        <td class="check">
                            <?php if ($rowData['対象日付'] >= $today && $rowData['isNormalSetting']): ?>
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
        </tbody>
    </table>
<?php endif; ?>
<input type="hidden" class="result-code" value="<?= h($resultCode) ?>"/>
