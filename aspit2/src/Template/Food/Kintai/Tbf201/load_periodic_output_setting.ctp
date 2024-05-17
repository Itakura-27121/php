<?php
//インポート
use App\Controller\Food\Kintai\Dao\Tbf201Dao;
use App\Controller\Food\Kintai\Tbf200Controller AS TBF200;
use App\Controller\Food\Kintai\Tbf201Controller AS TBF201;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $searchFormData
 * @var array         $pattern
 * @var array         $outputSpanDateList
 * @var array         $outputSpanWeekDateList
 * @var array         $outputTimeList_H
 * @var array         $outputTimeList_M
 * @var array         $targetDateRangeList
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */
//機能区分：全機能(標準パターン) かつ 処理モード：編集の場合、定期出力不可
$disabled = (($pattern['機能区分'] === Tbf201Dao::NORMAL_PATTERN && $searchFormData['shoriMode'] === Tbf201Dao::SHORI_MODE_EDIT)
    || ($pattern['区分'] === Tbf200::DL_PATTERN_PAID_HOLIDAY_MNG || $pattern['区分'] === Tbf200::DL_PATTERN_PAID_HOLIDAY_HST));
?>
<div id="detailArea_loadPeriodicOutputSetting" class="fixed-term-output-setting">
    <?php if ($pattern['機能区分'] === Tbf201Dao::NORMAL_PATTERN && $searchFormData['shoriMode'] === Tbf201Dao::SHORI_MODE_EDIT): ?>
        <?php /*機能区分：全機能(標準パターン) かつ 処理モード：編集の場合、定期出力不可*/ ?>
        <div class="periodic-output-message">
            <div class="flexbox-center">
                <span class="notice-message">
                    移行データのため定期出力はできません。<br>複写して新しいパターンを作成してください。
                </span>
            </div>
        </div>
    <?php endif; ?>
    <div class="flexbox-space-between">
        <div></div>
        <div class="flexbox-center">
            <table class="criteria-table fixed-term-output-header">
                <tr>
                    <td class="criteria-cell-label fixed-term-output-label">
                        定期出力
                    </td>
                    <td class="fixed-term-output-item">
                        <?= $this->AspitFood->radio('fixedTermOutput', ['0' => '実施しない', '1' => '実施する'], ['val' => h($pattern['定期出力有無']), 'disabled' => $disabled]) ?>
                    </td>
                </tr>
            </table>
        </div>
        <div></div>
    </div>
    <div class="flexbox-space-between">
        <div>
            <div id="backToStep3" class="reset-criteria-button text-button action-text-button backToStep3">
                戻る
            </div>
        </div>
        <div>
            <div id="forwardToStep5" class="reset-criteria-button text-button action-text-button forwardToStep5">
                抽出条件設定
            </div>
        </div>
    </div>
    <table class="criteria-table fixed-term-output">
        <tr>
            <td class="criteria-cell-label">出力間隔</td>
            <td>
                <div class="item-radio output-span">
                    <?= $this->AspitFood->radio('outputSpan', ['1' => '毎月', '2' => '毎週', '3' => '毎日'], ['val' => h($pattern['出力間隔区分'])]) ?>
                </div>
                <div class="item-radio">
                    <div>
                        <?= $this->AspitFood->select('outputSpanDateList', $outputSpanDateList, ['val' => h($pattern['毎月出力日'])]); ?>日
                    </div>
                    <div>
                        <?= $this->AspitFood->select('outputSpanWeekDateList', $outputSpanWeekDateList, ['val' => h($pattern['毎週出力曜日'])]); ?>曜日
                    </div>
                </div>
            </td>
            <td class="criteria-cell-label">出力時間</td>
            <td>
                <?= $this->AspitFood->select('outputTimeList_H', $outputTimeList_H, ['val' => h(substr($pattern['出力時間'], 0, 2))]); ?>
                ：
                <?= $this->AspitFood->select('outputTimeList_M', $outputTimeList_M, ['val' => h(substr($pattern['出力時間'],  -2))]); ?>
            </td>
        </tr>
        <?php if ($pattern['区分'] === TBF200::DL_PATTERN_EMPLOYEE): ?>
        <tr>
            <td class="criteria-cell-label">対象データ</td>
            <td colspan="3">
                <?= $this->AspitFood->radio('employeeDataKubun', ['2' => '従業員情報', '3' => '従業員履歴'], ['val' => h($pattern['対象データ'])]) ?>
            </td>
        </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">抽出期間</td>
            <td colspan="3">
                <?= $this->AspitFood->radio('targetDateRange', ['2' => '前月度分', '1' => '当月度分', '3' => '直近'], ['val' => h($pattern['抽出期間区分'])]) ?>
                <?= $this->AspitFood->select('targetDateRangeList', $targetDateRangeList, ['val' => h($pattern['抽出期間日数'])]); ?>
                日分
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">空ファイル作成</td>
            <td colspan="3">
                出力データが無い場合に空ファイルを作成するか：
                <?= $this->AspitFood->radio('emptyFileKubun', ['1' => '作成する', '0' => '作成しない'], ['val' => h($pattern['空ファイル作成フラグ'])]) ?>
            </td>
        </tr>
        <tr class="display-none">
            <td class="criteria-cell-label" rowspan="3">ファイル作成区分</td>
            <td colspan="3">
                <?= $this->AspitFood->radio('fileKubun', ['1' => '追記', '2' => '上書き', '3' => '別ファイル'], ['val' => '2']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">ファイル作成区分</td>
            <td colspan="3">
                <?= $this->AspitFood->radio('tenpoKubun', ['0' => '全店単一ファイル', '1' => '店舗別にファイル作成'], ['val' => h($pattern['ファイル分割データ単位'])]) ?>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                ファイル名：
                <span id="lblFileName"><?= h($pattern['DLファイル名']) ?></span>
                <?= TBF201::FILE_NAME_COMMENTS ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($searchFormData['hidCreateDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($searchFormData['hidPatternCode'])]); ?>
<?= $this->AspitFood->hidden('hidPatternDetailListCnt', ['val' => h(count($pattern))]); ?>
<?= $this->AspitFood->hidden('txtDLFileName', ['val' => h($pattern['DLファイル名'])]); ?>
<?= $this->AspitFood->hidden('hidKubun', ['val' => h($pattern['区分'])]); ?>
<?= $this->AspitFood->hidden('hidKintaiPattern', ['val' => h($pattern['勤怠パターン'])]); ?>
<?= $this->AspitFood->hidden('hidTargetViewName', ['val' => h($searchFormData['hidTargetViewName'])]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '4']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcmode'])]); ?>
<?= $this->AspitFood->hidden('resultCode_loadPeriodicOutputSetting', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('hidAddCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidRemoveCount', ['val' => '0']); ?>
