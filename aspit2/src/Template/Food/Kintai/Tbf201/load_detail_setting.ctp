<?php
//インポート
use App\Common\Enum\UserType;
use App\Controller\Food\Kintai\Tbf200Controller AS TBF200;
use App\Controller\Food\Kintai\Tbf201Controller AS TBF201;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $searchFormData
 * @var mixed[]       $pattern
 * @var mixed[]       $patternDetail
 * @var mixed[]       $convertListForSelect
 * @var mixed[]       $fractionDigit
 * @var mixed[]       $fractionKubun
 * @var mixed[]       $fixOutputType
 * @var mixed[]       $formatDateForSelect
 * @var mixed[]       $formatTimeForSelect
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 24.4.10 V2A9-477 勤怠データダウンロードにて[マスタ基本単価_当月度開始時点]項目を追加する件（s-1217） by 川上
 */
?>
<div id="detailArea_loadDetailSetting">
    <div class="flexbox-space-between advanced-setting-page-move">
        <div>
            <div id="backToStep2_top" class="reset-criteria-button text-button action-text-button backToStep2">
                戻る
            </div>
        </div>
        <div>
            <div id="forwardToStep4_top" class="reset-criteria-button text-button action-text-button forwardToStep4">
                定期出力設定
            </div>
        </div>
    </div>
    <table class="criteria-table advanced-setting">
        <tr>
            <td class="criteria-cell-label" rowspan="2">出力形式</td>
            <td rowspan="2">
                <div class="item-radio">
                    <?= $this->AspitFood->radio('outputType', ['1' => 'CSV形式', '2' => '固定長CSV形式', '3' => '固定長'], ['val' => h($pattern['出力形式'])]) ?>
                </div>
            </td>
            <td rowspan="2">
                <label for="outputHeader">
                    <?= $this->AspitFood->checkbox('outputHeader', ['id' => 'outputHeader', 'checked' => h($pattern['ヘッダ出力有無'])]) ?>
                    ヘッダ出力
                </label>
            </td>
            <td class="criteria-cell-label">ダウンロードパターン名</td>
            <td>
                <?= $this->AspitFood->text('downloadPatternName', 50, ['value' => $pattern['パターン名称'], 'class' => 'width-full']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ダウンロードファイル名</td>
            <td>
                <?= $this->AspitFood->text('downloadFileName', 50, ['value' => $pattern['DLファイル名'], 'class' => 'width-full']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">圧縮形式</td>
            <td class="advanced-setting-item" colspan="2">
                <?= $this->AspitFood->radio('pressType', ['1' => 'CAB形式', '2' => 'ZIP形式', '3' => '非圧縮'], ['val' => h($pattern['圧縮形式'])]) ?>
            </td>
            <td class="criteria-cell-label">ダウンロード使用</td>
            <td class="advanced-setting-item">
                <?= $this->AspitFood->radio('useDownload', ['1' => '使用する', '0' => '使用しない'], ['val' => h($pattern['画面表示フラグ'])]) ?>
            </td>
        </tr>
        <?php if ($this->getAspitSession()->workUserType() === UserType::SVR): ?>
            <?= $this->AspitFood->hidden('targetUser', ['val' => '2']); ?>
        <?php else: ?>
            <tr>
                <td class="criteria-cell-label">対象ユーザ</td>
                <td colspan="4">
                    <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                        <?= $this->AspitFood->radio('targetUser', ['0' => '全店舗利用可能', '1' => '作成した店舗のみ利用可能', '2' => '作成したユーザのみ利用可能'], ['val' => h($pattern['DL対象'])]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('targetUser', ['1' => '作成した店舗のみ利用可能', '2' => '作成したユーザのみ利用可能'], ['val' => (h($pattern['DL対象']) === '0') ? '1' : h($pattern['DL対象'])]) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">説明</td>
            <td colspan="4">
                <?= $this->AspitFood->text('description', 100, ['class' => 'width-full', 'val' => $pattern['説明']]); ?>
            </td>
        </tr>
    </table>
    <table id="detailTable_loadDetailSetting" class="detail-table">
        <thead>
        <tr>
            <td>項目順</td>
            <td>ヘッダ項目名</td>
            <td>項目名</td>
            <td>集計区分</td>
            <td>型</td>
            <td>桁・小数</td>
            <td>変換区分</td>
            <td>項目別詳細設定</td>
            <td>選択</td>
        </tr>
        </thead>
        <tbody>
        <?php $disabledFlg = ($pattern['区分'] === TBF200::DL_PATTERN_PAIDHOLIDAY_MNG || $pattern['区分'] === TBF200::DL_PATTERN_PAIDHOLIDAY_HST) ? 'disabled' : '' ?>
        <?php foreach ($patternDetail as $key => $row): ?>
            <tr id="trPatternMeisai_<?= $key ?>">
                <td>
                    <?= h(number_format($row['wk項目順'])) ?>
                    <?= $this->AspitFood->hidden('hidItemCode_' . $key, ['val' => h($row['項目CD'])]); ?>
                    <?= $this->AspitFood->hidden('hidFixOutputType_' . $key, ['val' => h($row['固定出力区分'])]); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('headerItemName_' . $key, 50, ['value' => $row['ヘッダ項目名'], 'class' => 'width-full']); ?>
                </td>
                <td>
                    <?php if ($row['固定出力区分'] === TBF201::FIXED_OUTPUT_KUBUN_FORMULA): ?>
                        <div class="reset-criteria-button text-button action-text-button calculationConfig" id="<?= $key ?>">
                            計算式設定
                        </div>
                    <?php else: ?>
                        <span><?= h(TBF201::convertColName($row['対象View項目名'])) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!$row['Isダミー項目'] && $row['項目型'] === TBF201::ITEM_TYPE_NUMERIC): ?>
                        <label for="summaryKubun_<?= $key ?>">
                            <?= $this->AspitFood->checkbox('summaryKubun_' . $key, ['id' => 'summaryKubun_' . $key, 'checked' => h($row['集計対象']), 'disabled' => $disabledFlg]) ?>
                            集計
                        </label>
                    <?php endif; ?>
                </td>
                <td>
                    <label for="dataType_<?= $key ?>"></label>
                    <select name="dataType_<?= $key ?>" id="dataType_<?= $key ?>" class="width-full">
                        <?php if ($row['システム項目型'] === TBF201::ITEM_TYPE_NUMERIC || $row['固定出力区分'] === TBF201::FIXED_OUTPUT_KUBUN_FORMULA): ?>
                            <?php if ($row['項目型'] === TBF201::ITEM_TYPE_NUMERIC): ?>
                                <option value="0" selected>数値</option>
                            <?php else: ?>
                                <option value="0">数値</option>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($row['固定出力区分'] !== TBF201::FIXED_OUTPUT_KUBUN_FORMULA): ?>
                            <?php if ($row['項目型'] === TBF201::ITEM_TYPE_STRING): ?>
                                <option value="1" selected>文字列</option>
                            <?php else: ?>
                                <option value="1">文字列</option>
                            <?php endif; ?>
                        <?php endif; ?>
                    </select>
                </td>
                <td>
                    <?php if ($pattern['出力形式'] === TBF201::OUTPUT_TYPE_CSV && $row['出力桁数'] === '0'): ?>
                        <?= $this->AspitFood->text('outputDigit_' . $key, 3, ['class' => 'numeric-3']); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->text('outputDigit_' . $key, 3, ['class' => 'numeric-3', 'value' => $row['出力桁数']]); ?>
                    <?php endif; ?>
                    <?php if ($row['出力小数点桁数'] === '0'): ?>
                        <?= $this->AspitFood->text('outputDecimalDigit_' . $key, 1, ['class' => 'numeric-2']); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->text('outputDecimalDigit_' . $key, 1, ['class' => 'numeric-2', 'value' => $row['出力小数点桁数']]); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($row['固定出力区分'] === TBF201::FIXED_OUTPUT_KUBUN_DB): ?>
                        <?= $this->AspitFood->select('convertKubun_' . $key, $convertListForSelect, ['class' => 'width-full', 'val' => $row['変換区分']]); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?= $this->AspitFood->hidden('hidFractionDisplayKubun_' . $key, ['val' => h($row['端数処理表示フラグ'])]); ?>
                    <?php if ($row['端数処理表示フラグ']): ?>
                        端数処理：
                        <?= $this->AspitFood->select('fractionDigit_' . $key, $fractionDigit, ['val' => h($row['端数処理桁数'])]); ?>
                        <?= $this->AspitFood->select('fractionKubun_' . $key, $fractionKubun, ['val' => h($row['端数処理区分'])]); ?>
                    <?php endif; ?>

                    <?php if ($row['Isダミー項目']): ?>
                        固定出力区分：
                        <?= $this->AspitFood->select('fixOutputType_' . $key, $fixOutputType, ['class' => 'fixOutputType', 'val' => h($row['固定出力区分'])]); ?>
                        固定値：
                        <?= $this->AspitFood->text('fixOutputValue_' . $key, 30, ['value' => $row['固定出力内容'], ($row['固定出力区分'] === TBF201::FIXED_OUTPUT_KUBUN_FIXED) ? '' : 'disabled']); ?>
                    <?php endif; ?>

                    <?php if ($row['フォーマット対象'] === TBF201::FORMAT_TARGET_DATE || $row['Isダミー項目']): ?>
                        フォーマット：
                        <?= $this->AspitFood->select('formatTarget_' . $key, $formatDateForSelect, ['val' => (is_null($row['出力フォーマット'])) ? '0' : h($row['出力フォーマット']), ($row['固定出力区分'] === TBF201::FIXED_OUTPUT_KUBUN_FIXED) ? 'disabled' : '']); ?>
                    <?php elseif ($row['フォーマット対象'] === TBF201::FORMAT_TARGET_GETSUDO): ?>
                        フォーマット：
                        <?= $this->AspitFood->select('formatTarget_' . $key, $formatTimeForSelect, ['val' => (is_null($row['出力フォーマット'])) ? '0' : h($row['出力フォーマット'])]); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button cancelItem">
                        解除
                    </div>
                    <?= $this->AspitFood->hidden('hidAddFlg_' . $key, ['val' => '0']); ?>
                    <?= $this->AspitFood->hidden('hidMeisaiDeletedFlg_' . $key, ['val' => '0']); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="flexbox-space-between advanced-setting-page-move">
        <div>
            <div id="backToStep2_bottom" class="reset-criteria-button text-button action-text-button backToStep2">
                戻る
            </div>
        </div>
        <div>
            <div id="forwardToStep4_bottom" class="reset-criteria-button text-button action-text-button forwardToStep4">
                定期出力設定
            </div>
        </div>
    </div>
</div>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($searchFormData['hidCreateDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($searchFormData['hidPatternCode'])]); ?>
<?= $this->AspitFood->hidden('hidTargetViewName', ['val' => h($searchFormData['hidTargetViewName'])]); ?>
<?= $this->AspitFood->hidden('hidPatternDetailListCnt', ['val' => h(count($patternDetail))]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '3']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcmode'])]); ?>
<?= $this->AspitFood->hidden('resultCode_loadDetailSetting', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('hidAddCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidRemoveCount', ['val' => '0']); ?>
