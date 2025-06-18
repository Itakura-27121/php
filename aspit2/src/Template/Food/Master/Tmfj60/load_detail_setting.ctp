<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」の詳細設定画面（ステップ３）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $searchFormData
 * @var array         $pattern
 * @var array         $patternDetail
 * @var array         $convertListForSelect
 * @var array         $fractionDigit
 * @var array         $fractionKubun
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 * @version  Rev 25.4.25   V2A9-1011 売上報告メールの機能追加（s-1302） by 中間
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
                抽出条件設定
            </div>
        </div>
    </div>
    <table class="criteria-table advanced-setting">
        <tr>
            <td class="criteria-cell-label">パターン名</td>
            <td>
                <?= $this->AspitFood->text('patternName', 50, ['value' => $pattern['パターン名称'], 'class' => 'width-full']); ?>
            </td>
            <td class="criteria-cell-label">出力形式</td>
            <td>
                <div class="action">
                    <div class="outputType-text">
                        <?php switch ($pattern['出力形式']) {
                            case '1': ?>
                                メール本文
                                <?php break; ?>
                            <?php case '2': ?>
                                PDF添付
                                <?php break; ?>
                            <?php case '3': ?>
                                CSV添付
                                <?php break; ?>
                            <?php } ?>
                    </div>
                    <?php if ($pattern['出力形式'] === "1"): ?>
                        <?php //出力形式：メール本文の場合のみ　?>
                        <div class="reset-criteria-button text-button action-text-button sampleConfig">
                            サンプル表示
                        </div>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php if ($searchFormData['hidOutputUnitKubun'] === "1"): ?>
            <tr>
                <td class="criteria-cell-label">並び順</td>
                <td colspan="4">
                    <?= $this->AspitFood->radio('sort', ['0' => '店舗CD順', '1' => '業態CD、店舗CD順', '2' => '地区CD、店舗CD順', '3' => '総売上順'], ['val' => h($pattern['明細順区分'])]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">小計出力</td>
                <td colspan="4">
                    <div class="item-radio subtotalOutputTd">
                        <?= $this->AspitFood->radio('subtotalOutput', ['0' => 'しない', '1' => 'する'], ['val' => h($pattern['小計出力ﾌﾗｸﾞ'])]) ?>
                        <div id="subtotalOutput_text"></div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">総合計出力</td>
                <td colspan="4">
                    <div class="item-radio">
                        <?= $this->AspitFood->radio('totalOutput', ['0' => 'しない', '1' => 'する'], ['val' => h($pattern['総合計出力ﾌﾗｸﾞ'])]) ?>
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?= $this->AspitFood->hidden('sort', ['val' => '0']); ?>
            <?= $this->AspitFood->hidden('subtotalOutput', ['val' => '0']); ?>
            <?= $this->AspitFood->hidden('totalOutput', ['val' => '0']); ?>
        <?php endif; ?>
        <?php if ($pattern['出力形式'] === "1"): ?>
            <?php //出力形式：メール本文の場合のみ　?>
            <tr>
                <td class="criteria-cell-label">ランキング出力</td>
                <td class="advanced-setting-item">
                    <?= $this->AspitFood->checkbox('salesRanking_1day', ['id' => 'salesRanking_1day', 'checked' => h($pattern['単日売上ランキング出力ﾌﾗｸﾞ']), 'disabled' => '0']) ?>
                    単日売上金額
                    <?= $this->AspitFood->checkbox('salesRanking_total', ['id' => 'salesRanking_total', 'checked' => h($pattern['累計売上ランキング出力ﾌﾗｸﾞ']), 'disabled' => '0']) ?>
                    累計売上金額
                </td>
                <td class="criteria-cell-label">ランキング数</td>
                <td class="advanced-setting-item">
                    <?= $this->AspitFood->text('rankingCount', 2, ['class' => 'numeric-2', 'val' => (h($pattern['ランキング数'] === '0' ? '' : $pattern['ランキング数']))]); ?>
                    ※空欄時は全店出力
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">説明</td>
            <td colspan="4">
                <?= $this->AspitFood->text('patternDescription', 100, ['class' => 'width-full', 'val' => h($pattern['説明'])]); ?>
            </td>
        </tr>
    </table>
    <table id="detailTable_loadDetailSetting" class="detail-table">
        <thead>
        <tr>
            <td>項目順</td>
            <td>出力項目名</td>
            <td>項目名</td>
            <?php /* 変換区分はプログラムに実装されているが、現在有効な項目が存在しないため非表示とする */ ?>
            <td class="display-none">変換区分</td>
            <?php if ($pattern['出力形式'] === "1"): ?>
                <?php //出力形式：メール本文の場合のみ ?>
                <td>接尾語</td>
            <?php endif; ?>
            <td>項目別詳細設定</td>
            <td>選択</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($patternDetail as $key => $row): ?>
            <tr id="trPatternMeisai_<?= $key ?>">
                <td>
                    <?= h(number_format($row['wk項目順'])) ?>
                    <?= $this->AspitFood->hidden('hidItemCode_' . $key, ['val' => h($row['項目CD'])]); ?>
                </td>
                <td>
                    <?php if ($row['項目型'] !== "2"): ?>
                        <?= $this->AspitFood->text('outputItemName_' . $key, 50, ['class' => 'width-full', 'value' => $row['出力項目名']]); ?>
                    <?php else: ?>
                        <?= h($row['出力項目名']) ?>
                        <?= $this->AspitFood->hidden('outputItemName_' . $key, ['val' => $row['出力項目名']]); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($row['項目型'] === "4"): ?>
                        <div class="reset-criteria-button text-button action-text-button calculationConfig" id="loadLayerFormulaSetting_<?= $key ?>"
                             data-key="<?= $key ?>"
                             data-set="<?= h($row['計算式設定ﾌﾗｸﾞ']) ?>">
                            計算式設定
                        </div>
                    <?php else: ?>
                        <?= h($row['項目名']) ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('itemName_' . $key, ['val' => $row['項目名']]); ?>
                </td>
                <td class="display-none">
                    <?php if ($row['項目型'] < "2"): ?>
                        <?= $this->AspitFood->select('convertKubun_' . $key, $convertListForSelect, ['class' => 'width-full', 'val' => h($row['変換区分'])]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->hidden('convertKubun_' . $key, ['val' => h($row['変換区分'])]); ?>
                    <?php endif; ?>
                </td>
                <?php if ($pattern['出力形式'] === "1"): ?>
                    <?php //出力形式：メール本文の場合のみ　?>
                    <td>
                        <?php if ($row['項目型'] !== "2" && $row['項目型'] !== "3"): ?>
                            <?= $this->AspitFood->text('suffix_' . $key, 50, ['class' => 'width-full', 'value' => h($row['接尾語'])]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('suffix_' . $key, ['val' => '']); ?>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <td>
                    <?php if ($row['項目型'] === "4"): ?>
                        端数処理：
                        <?= $this->AspitFood->select('fractionDigit_' . $key, $fractionDigit, ['val' => h($row['端数処理桁数']) === '0' ? '2' : h($row['端数処理桁数'])]); ?>
                        <?= $this->AspitFood->select('fractionKubun_' . $key, $fractionKubun, ['val' => h($row['端数処理区分']) === '0' ? '1' : h($row['端数処理区分'])]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->hidden('fractionDigit_' . $key, ['val' => '0']); ?>
                        <?= $this->AspitFood->hidden('fractionKubun_' . $key, ['val' => '0']); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button cancelItem">
                        解除
                    </div>
                    <?= $this->AspitFood->hidden('hidAddFlg_' . $key, ['val' => '0']); ?>
                    <?= $this->AspitFood->hidden('hidItemType_' . $key, ['val' => h($row['項目型'])]); ?>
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
                抽出条件設定
            </div>
        </div>
    </div>
</div>
<input type="hidden" id="resultCode_loadDetailSetting" value="<?= h($resultCode) ?>"/>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($searchFormData['hidCreateDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($searchFormData['hidPatternCode'])]); ?>
<?= $this->AspitFood->hidden('hidPatternDetailListCnt', ['val' => h(count($patternDetail))]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '3']); ?>
<?= $this->AspitFood->hidden('hidAddCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidRemoveCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidOutputUnitKubun', ['val' => h($searchFormData['hidOutputUnitKubun'])]); ?>
<?= $this->AspitFood->hidden('outputType', ['val' => h($searchFormData['outputType'])]); ?>
