<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」のパターン設定画面（ステップ３）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?php /*TODO: ↓ここから勤怠データダウンロードのコピペ */ ?>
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
                <?= $this->AspitFood->text('patternName', 50, ['value' => 'パターン名ららら', 'class' => 'width-full']); ?>
            </td>
            <td class="criteria-cell-label" rowspan="2">出力形式</td>
            <td rowspan="2">
                <div class="action">
                    <div>メール本文</div>
                    <div class="reset-criteria-button text-button action-text-button sampleConfig" id="key">
                        サンプル表示
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">総合計出力</td>
            <td>
                <div class="item-radio">
                    <?= $this->AspitFood->radio('totalOutput', ['0' => 'しない', '1' => 'する'], ['val' => '0']) ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">並び順</td>
            <td colspan="4">
                <?= $this->AspitFood->radio('sort', ['0' => '店舗CD順', '1' => '業態CD、店舗CD順', '2' => '地区CD、店舗CD順', '3' => '総売上順'], ['val' => '0']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">ランキング出力</td>
            <td class="advanced-setting-item">
                <?= $this->AspitFood->checkbox('salesRanking_1day_', ['id' => 'salesRanking_1day_', 'checked' => '1', 'disabled' => '0']) ?>
                単日売上金額
                <?= $this->AspitFood->checkbox('salesRanking_total_', ['id' => 'salesRanking_total_', 'checked' => '1', 'disabled' => '0']) ?>
                累計売上金額
            </td>
            <td class="criteria-cell-label">ランキング数</td>
            <td class="advanced-setting-item">
                <?= $this->AspitFood->text('rankingCount', 2, ['class' => 'numeric-2', 'val' => '5']); ?>
                ※空欄時は全店出力
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">説明</td>
            <td colspan="4">
                <?= $this->AspitFood->text('patternDescription', 100, ['class' => 'width-full', 'val' => '説明ららら']); ?>
            </td>
        </tr>
    </table>
    <table id="detailTable_loadDetailSetting" class="detail-table">
        <thead>
        <tr>
            <td>項目順</td>
            <td>出力項目名</td>
            <td>項目名</td>
            <td>変換区分</td>
            <td>接尾語</td>
            <td>項目別詳細設定</td>
            <td>選択</td>
        </tr>
        </thead>
        <tbody>
        <?php //$disabledFlg = ($pattern['区分'] === TBF200::DL_PATTERN_PAID_HOLIDAY_MNG || $pattern['区分'] === TBF200::DL_PATTERN_PAID_HOLIDAY_HST) ? 'disabled' : '' ?>
        <?php //foreach ($patternDetail as $key => $row): ?>
        <tr id="trPatternMeisai_key">
            <td>
                1
            </td>
            <td>
                <?= $this->AspitFood->text('headerItemName_', 50, ['class' => 'width-full', 'value' => '出力項目名ららら']); ?>
            </td>
            <td>
                <?php //if ($row['固定出力区分'] === TBF201::FIXED_OUTPUT_KUBUN_FORMULA): ?>
                <div class="reset-criteria-button text-button action-text-button calculationConfig" id="key">
                    計算式設定
                </div>
                <?php //else: ?>
                <?php //TODO:項目名 ?>
                <?php //endif; ?>
            </td>
            <td>
                変換区分セレクト
            </td>
            <td>
                <?= $this->AspitFood->text('suffix_', 50, ['class' => 'width-full', 'value' => '接尾語']); ?>
            </td>
            <td>
                <?php //if ($row['端数処理表示フラグ']): ?>
                端数処理：セレクトなど
                <?php //endif; ?>
            </td>
            <td>
                <div id="key" class="reset-criteria-button text-button action-text-button cancelItem">
                    解除
                </div>
            </td>
        </tr>
        <?php //endforeach; ?>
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
<?php /*TODO: ↑ここまで勤怠データダウンロードのコピペ */ ?>
<input type="hidden" id="resultCode_loadDetailSetting" value="<?= h($resultCode) ?>"/>
