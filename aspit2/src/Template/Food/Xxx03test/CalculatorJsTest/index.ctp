<?php
//インポート
use App\Common\Enum\Food\Master\TaxKubun;
use App\Common\Enum\Food\Master\TaxRateKubun;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\NumberUtility;
use App\View\AspitFoodView;

/**
 * Calculator.jsのテスト画面のCTPファイル
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $reducedTaxRate
 * @var string        $standardTaxRate
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">Calculator.jsのテスト画面</div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 条件コンテンツの開始 ▼▼▼*/ ?>
<div class="criteria-none-tab">
    <h2>入力パラメータ（HF）</h2>
    <table class="criteria-table" style="width: auto">
        <tbody>
        <tr>
            <td class="criteria-cell-label">
                消費税計算端数桁数
            </td>
            <td>
                taxCalc_hasuShoriDigitKubun
            </td>
            <td>
                <?php
                $hasuShoriDigitKubunList = [
                    1 => '1円',
                    2 => '10円',
                    3 => '100円',
                ];
                ?>
                <?= $this->AspitFood->radio('taxCalc_hasuShoriDigitKubun', $hasuShoriDigitKubunList, ['val' => 1]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                消費税計算端数処理区分
            </td>
            <td>
                taxCalc_hasuShoriMethod
            </td>
            <td>
                <?php
                $hasuShoriMethodList = [
                    NumberUtility::HASU_SHORI_METHOD_FLOOR   => '切捨て',
                    NumberUtility::HASU_SHORI_METHOD_ROUND   => '四捨五入',
                    NumberUtility::HASU_SHORI_METHOD_CEILING => '切上げ',
                ];
                ?>
                <?= $this->AspitFood->radio('taxCalc_hasuShoriMethod', $hasuShoriMethodList, ['val' => NumberUtility::HASU_SHORI_METHOD_ROUND]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                合計端数桁数
            </td>
            <td>
                summary_hasuShoriDigitKubun
            </td>
            <td>
                <?php
                $hasuShoriDigitKubunList = [
                    1 => '1円',
                    2 => '10円',
                    3 => '100円',
                ];
                ?>
                <?= $this->AspitFood->radio('summary_hasuShoriDigitKubun', $hasuShoriDigitKubunList, ['val' => 1]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                合計端数処理区分
            </td>
            <td>
                summary_hasuShoriMethod
            </td>
            <td>
                <?= $this->AspitFood->radio('summary_hasuShoriMethod', $hasuShoriMethodList, ['val' => NumberUtility::HASU_SHORI_METHOD_ROUND]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                締日
            </td>
            <td>
                shimeDay
            </td>
            <td>
                <?= $this->AspitFood->text('shimeDay', 2, ['val' => '99']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                基準日
            </td>
            <td>
                baseDate
            </td>
            <td id="baseDate_cell">
                <?php
                $today = date_create_immutable('today');
                $minYear = $today->modify('-2 year')->format('Y');
                $maxYear = $today->modify('+1 year')->format('Y');
                ?>
                <?= $this->AspitFood->nengappi('baseDate', $minYear, $maxYear, $today->format(DateTimeUtility::DATE), ['withoutWeek' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                軽減税率開始日
            </td>
            <td>
                reducedTaxRateStartDate
            </td>
            <td id="reducedTaxRateStartDate_cell">
                <?= $this->AspitFood->nengappi('reducedTaxRateStartDate', $minYear, $maxYear, '2019/10/01', ['withoutWeek' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                消費税計算方法切替月度
            </td>
            <td>
                taxCalcMethodSwitchGetsudo
            </td>
            <td>
                <?= $this->AspitFood->nengetsu('taxCalcMethodSwitchGetsudo', $minYear, $maxYear, '2020/01', ['getsudo' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                消費税計算方法
            </td>
            <td>
                taxCalcMethod
            </td>
            <td>
                <?php
                $taxCalcMethodList = [
                    1 => '税抜積上げ',
                    2 => '税込積上げ',
                ];
                ?>
                <?= $this->AspitFood->radio('taxCalcMethod', $taxCalcMethodList, ['val' => 1]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                伝票区分
            </td>
            <td>
                denpyoKubun
            </td>
            <td>
                <?php
                $denpyoKubunList = [
                    0 => '仕入',
                    1 => '返品',
                    2 => '消費税調整',
                ];
                ?>
                <?= $this->AspitFood->radio('denpyoKubun', $denpyoKubunList, ['val' => 0]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                返品元年月
            </td>
            <td>
                henpinMotoNengetsu
            </td>
            <td id="henpinMotoNengetsu_cell">
                <?= $this->AspitFood->nengetsu('henpinMotoNengetsu', $minYear, $maxYear, '', ['prependBlank' => true]) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                旧税率フラグ
            </td>
            <td>
                oldTaxRateFlag
            </td>
            <td>
                <?= $this->AspitFood->checkbox('oldTaxRateFlag', ['id' => 'oldTaxRateFlag', 'checked' => false]) ?>
                <label for="oldTaxRateFlag">旧税率を利用する</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                軽減税率
            </td>
            <td>
                reducedTaxRate
            </td>
            <td>
                <?= $this->AspitFood->text('reducedTaxRate', 5, ['val' => number_format_trim_zero($reducedTaxRate, 1)]) ?>
                <span id="reducedTaxRate_alert" style="color: red">他のパラメータ設定により、８固定になります。</span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                標準税率
            </td>
            <td>
                standardTaxRate
            </td>
            <td>
                <?= $this->AspitFood->text('standardTaxRate', 5, ['val' => number_format_trim_zero($standardTaxRate, 1)]) ?>
                <span id="standardTaxRate_alert" style="color: red">他のパラメータ設定により、８固定になります。</span>
            </td>
        </tr>
        </tbody>
    </table>
    <h2>入力パラメータ（MF）</h2>
    <table class="detail-table" style="width: auto">
        <thead>
        <tr>
            <td rowspan="2">No</td>
            <td rowspan="2">チェック</td>
            <td>仕入数量</td>
            <td>マスタ単価（画面入力単価）</td>
            <td>マスタ店舗単価（画面入力単価）</td>
            <td>税率区分（0:軽減税率 1:標準税率）</td>
            <td>税区分（0:外税 1:内税 2:非課税）</td>
        </tr>
        <tr>
            <td>shiireAmount</td>
            <td>tanka</td>
            <td>tenpoTanka</td>
            <td>taxRateKubun</td>
            <td>taxKubun</td>
        </tr>
        </thead>
        <tbody>
        <?php for ($no = 1; $no <= 6; $no++): ?>
            <tr>
                <td>
                    <?= h($no) ?>
                </td>
                <td>
                    <?php
                    $checked = ($no === 1);
                    $disabled = ($no === 1);
                    ?>
                    <?= $this->AspitFood->checkbox('check_' . $no, ['id' => 'check_' . $no, 'checked' => $checked, 'disabled' => $disabled]) ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('shiireAmount_' . $no, 12, ['class' => 'numeric-12']) ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('tanka_' . $no, 12, ['class' => 'numeric-12']) ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('tenpoTanka_' . $no, 12, ['class' => 'numeric-12']) ?>
                </td>
                <td>
                    <?= $this->AspitFood->radio('taxRateKubun_' . $no, TaxRateKubun::getList(), ['val' => TaxRateKubun::REDUCED]) ?>
                </td>
                <td>
                    <?= $this->AspitFood->radio('taxKubun_' . $no, TaxKubun::getList(), ['val' => TaxKubun::SOTOZEI]) ?>
                </td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
</div>
<?php $this->end(); /*▲▲▲ 条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionCaluculateTax" class="request-action-button text-button" style="width: auto">
        消費税計算処理（aspit.calculateTax(vParameterMap)）
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>


<div class="criteria-none-tab" id="calculateTaxResultContainer">
    <h2>出力結果（HF）</h2>
    <table class="criteria-table" style="width: auto; background-color: white">
        <thead>
        <tr>
            <td></td>
            <td></td>
            <td class="criteria-cell-label" style="width: 65px;">値</td>
            <td></td>
            <td></td>
            <td class="criteria-cell-label" style="width: 65px;">値</td>
            <td></td>
            <td></td>
            <td class="criteria-cell-label" style="width: 65px;">値</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="criteria-cell-label">税抜金額</td>
            <td>kingakuExcludeTax</td>
            <td><span id="kingakuExcludeTax"></span></td>
            <td class="criteria-cell-label">消費税額</td>
            <td>tax</td>
            <td><span id="tax"></span></td>
            <td class="criteria-cell-label">税込金額</td>
            <td>kingakuIncludeTax</td>
            <td><span id="kingakuIncludeTax"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額_外税対象</td>
            <td>kingakuExcludeTax_sotozeiTarget</td>
            <td><span id="kingakuExcludeTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">消費税額_外税対象</td>
            <td>tax_sotozeiTarget</td>
            <td><span id="tax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">税込金額_外税対象</td>
            <td>kingakuIncludeTax_sotozeiTarget</td>
            <td><span id="kingakuIncludeTax_sotozeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額_内税対象</td>
            <td>kingakuExcludeTax_uchizeiTarget</td>
            <td><span id="kingakuExcludeTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">消費税額_内税対象</td>
            <td>tax_uchizeiTarget</td>
            <td><span id="tax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">税込金額_内税対象</td>
            <td>kingakuIncludeTax_uchizeiTarget</td>
            <td><span id="kingakuIncludeTax_uchizeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額</td>
            <td>tenpoKingakuExcludeTax</td>
            <td><span id="tenpoKingakuExcludeTax"></span></td>
            <td class="criteria-cell-label">店舗消費税額</td>
            <td>tenpoTax</td>
            <td><span id="tenpoTax"></span></td>
            <td class="criteria-cell-label">店舗税込金額</td>
            <td>tenpoKingakuIncludeTax</td>
            <td><span id="tenpoKingakuIncludeTax"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額_外税対象</td>
            <td>tenpoKingakuExcludeTax_sotozeiTarget</td>
            <td><span id="tenpoKingakuExcludeTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">店舗消費税額_外税対象</td>
            <td>tenpoTax_sotozeiTarget</td>
            <td><span id="tenpoTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">店舗税込金額_外税対象</td>
            <td>tenpoKingakuIncludeTax_sotozeiTarget</td>
            <td><span id="tenpoKingakuIncludeTax_sotozeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額_内税対象</td>
            <td>tenpoKingakuExcludeTax_uchizeiTarget</td>
            <td><span id="tenpoKingakuExcludeTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">店舗消費税額_内税対象</td>
            <td>tenpoTax_uchizeiTarget</td>
            <td><span id="tenpoTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">店舗税込金額_内税対象</td>
            <td>tenpoKingakuIncludeTax_uchizeiTarget</td>
            <td><span id="tenpoKingakuIncludeTax_uchizeiTarget"></span></td>
        </tr>
        <tr>
            <td colspan="9" class="criteria-cell-label">標準分（standard）</td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額</td>
            <td>kingakuExcludeTax</td>
            <td><span id="standard_kingakuExcludeTax"></span></td>
            <td class="criteria-cell-label">消費税額</td>
            <td>tax</td>
            <td><span id="standard_tax"></span></td>
            <td class="criteria-cell-label">税込金額</td>
            <td>kingakuIncludeTax</td>
            <td><span id="standard_kingakuIncludeTax"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額_外税対象</td>
            <td>kingakuExcludeTax_sotozeiTarget</td>
            <td><span id="standard_kingakuExcludeTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">消費税額_外税対象</td>
            <td>tax_sotozeiTarget</td>
            <td><span id="standard_tax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">税込金額_外税対象</td>
            <td>kingakuIncludeTax_sotozeiTarget</td>
            <td><span id="standard_kingakuIncludeTax_sotozeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額_内税対象</td>
            <td>kingakuExcludeTax_uchizeiTarget</td>
            <td><span id="standard_kingakuExcludeTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">消費税額_内税対象</td>
            <td>tax_uchizeiTarget</td>
            <td><span id="standard_tax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">税込金額_内税対象</td>
            <td>kingakuIncludeTax_uchizeiTarget</td>
            <td><span id="standard_kingakuIncludeTax_uchizeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額</td>
            <td>tenpoKingakuExcludeTax</td>
            <td><span id="standard_tenpoKingakuExcludeTax"></span></td>
            <td class="criteria-cell-label">店舗消費税額</td>
            <td>tenpoTax</td>
            <td><span id="standard_tenpoTax"></span></td>
            <td class="criteria-cell-label">店舗税込金額</td>
            <td>tenpoKingakuIncludeTax</td>
            <td><span id="standard_tenpoKingakuIncludeTax"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額_外税対象</td>
            <td>tenpoKingakuExcludeTax_sotozeiTarget</td>
            <td><span id="standard_tenpoKingakuExcludeTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">店舗消費税額_外税対象</td>
            <td>tenpoTax_sotozeiTarget</td>
            <td><span id="standard_tenpoTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">店舗税込金額_外税対象</td>
            <td>tenpoKingakuIncludeTax_sotozeiTarget</td>
            <td><span id="standard_tenpoKingakuIncludeTax_sotozeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額_内税対象</td>
            <td>tenpoKingakuExcludeTax_uchizeiTarget</td>
            <td><span id="standard_tenpoKingakuExcludeTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">店舗消費税額_内税対象</td>
            <td>tenpoTax_uchizeiTarget</td>
            <td><span id="standard_tenpoTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">店舗税込金額_内税対象</td>
            <td>tenpoKingakuIncludeTax_uchizeiTarget</td>
            <td><span id="standard_tenpoKingakuIncludeTax_uchizeiTarget"></span></td>
        </tr>
        <tr>
            <td colspan="9" class="criteria-cell-label">軽減分（reduced）</td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額</td>
            <td>kingakuExcludeTax</td>
            <td><span id="reduced_kingakuExcludeTax"></span></td>
            <td class="criteria-cell-label">消費税額</td>
            <td>tax</td>
            <td><span id="reduced_tax"></span></td>
            <td class="criteria-cell-label">税込金額</td>
            <td>kingakuIncludeTax</td>
            <td><span id="reduced_kingakuIncludeTax"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額_外税対象</td>
            <td>kingakuExcludeTax_sotozeiTarget</td>
            <td><span id="reduced_kingakuExcludeTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">消費税額_外税対象</td>
            <td>tax_sotozeiTarget</td>
            <td><span id="reduced_tax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">税込金額_外税対象</td>
            <td>kingakuIncludeTax_sotozeiTarget</td>
            <td><span id="reduced_kingakuIncludeTax_sotozeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">税抜金額_内税対象</td>
            <td>kingakuExcludeTax_uchizeiTarget</td>
            <td><span id="reduced_kingakuExcludeTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">消費税額_内税対象</td>
            <td>tax_uchizeiTarget</td>
            <td><span id="reduced_tax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">税込金額_内税対象</td>
            <td>kingakuIncludeTax_uchizeiTarget</td>
            <td><span id="reduced_kingakuIncludeTax_uchizeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額</td>
            <td>tenpoKingakuExcludeTax</td>
            <td><span id="reduced_tenpoKingakuExcludeTax"></span></td>
            <td class="criteria-cell-label">店舗消費税額</td>
            <td>tenpoTax</td>
            <td><span id="reduced_tenpoTax"></span></td>
            <td class="criteria-cell-label">店舗税込金額</td>
            <td>tenpoKingakuIncludeTax</td>
            <td><span id="reduced_tenpoKingakuIncludeTax"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額_外税対象</td>
            <td>tenpoKingakuExcludeTax_sotozeiTarget</td>
            <td><span id="reduced_tenpoKingakuExcludeTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">店舗消費税額_外税対象</td>
            <td>tenpoTax_sotozeiTarget</td>
            <td><span id="reduced_tenpoTax_sotozeiTarget"></span></td>
            <td class="criteria-cell-label">店舗税込金額_外税対象</td>
            <td>tenpoKingakuIncludeTax_sotozeiTarget</td>
            <td><span id="reduced_tenpoKingakuIncludeTax_sotozeiTarget"></span></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗税抜金額_内税対象</td>
            <td>tenpoKingakuExcludeTax_uchizeiTarget</td>
            <td><span id="reduced_tenpoKingakuExcludeTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">店舗消費税額_内税対象</td>
            <td>tenpoTax_uchizeiTarget</td>
            <td><span id="reduced_tenpoTax_uchizeiTarget"></span></td>
            <td class="criteria-cell-label">店舗税込金額_内税対象</td>
            <td>tenpoKingakuIncludeTax_uchizeiTarget</td>
            <td><span id="reduced_tenpoKingakuIncludeTax_uchizeiTarget"></span></td>
        </tr>
        </tbody>
    </table>
    <h2>出力結果（MF）</h2>
    <table class="detail-table" style="width: auto">
        <thead>
        <tr>
            <td rowspan="2">No</td>
            <td>税抜単価</td>
            <td>税抜店舗単価</td>
            <td>単価消費税</td>
            <td>店舗単価消費税</td>
            <td>金額</td>
            <td>店舗金額</td>
        </tr>
        <tr>
            <td>tankaExcludeTax</td>
            <td>tenpoTankaExcludeTax</td>
            <td>tankaTax</td>
            <td>tenpoTankaTax</td>
            <td>kingaku</td>
            <td>tenpoKingaku</td>
        </tr>
        </thead>
        <tbody>
        <?php for ($no = 1; $no <= 6; $no++): ?>
            <tr>
                <td>
                    <?= h($no) ?>
                </td>
                <td>
                    <span id="tankaExcludeTax_<?= h($no) ?>"></span>
                </td>
                <td>
                    <span id="tenpoTankaExcludeTax_<?= h($no) ?>"></span>
                </td>
                <td>
                    <span id="tankaTax_<?= h($no) ?>"></span>
                </td>
                <td>
                    <span id="tenpoTankaTax_<?= h($no) ?>"></span>
                </td>
                <td>
                    <span id="kingaku_<?= h($no) ?>"></span>
                </td>
                <td>
                    <span id="tenpoKingaku_<?= h($no) ?>"></span>
                </td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
</div>


<?php /* 消費税計算用JSの追加 */ ?>
<?php $this->addModuleJsList('Juchu', 'Calculator'); ?>
