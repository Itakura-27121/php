<?php
//インポート
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Shiire\Item\Tsf050RequestData;
use App\View\AspitFoodView;

/**
 * 「仕入伝票」の伝票登録画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView     $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string            $urlOfBackToMenu
 * @var string            $mainTitle
 * @var string            $subTitle
 * @var string            $module
 * @var string            $fcmode
 * @var string            $tenpoKubun
 * @var string            $baseDate
 * @var bool              $isPopup
 * @var bool              $isAspit
 * @var bool              $isTenpo
 * ・コントローラーで設定したView変数
 * @var Tsf050RequestData $Tsf050requestData
 * @var array             $headerData
 * @var array             $meisaiDataList
 * @var array             $fixedSettingList
 * @var array             $variableSettingList
 * @var array             $rangeYearList
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version Rev 19.6.24  No.18_015 軽減税率対応(s-57) ロジック実装 by 川村
 * @version Rev 24.11.08 V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 */

/**
 * 指定値の差異の判定処理。
 *
 * ・違算表示で利用。差異がある場合、クラスを返却する。
 *
 * @param string $value1 指定値1
 * @param string $value2 指定値2
 * @return string 差異がある場合、色変更クラス
 */
$getIsanInfoClass = function ($value1, $value2) {
    return ($value1 !== $value2 ? 'isan-info-difference' : '');
};

//タイトルの変更
$mainTitle = $Tsf050requestData->mainTitle();
//タイトルのクラスの設定
$mainTitleClass = $Tsf050requestData->getTitleClass();
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($Tsf050requestData->showCommandOpenTmfk20()): ?>
    <li id="commandOpenTmfk20" class="text-button command-button">設定状況<br/>確認</li>
<?php endif; ?>
<?php if ($Tsf050requestData->showCommandGotoTsf040()): ?>
    <li id="commandGotoTsf040" class="text-button command-button">仕入伝票<br/>一覧</li>
<?php endif; ?>
<?php if ($Tsf050requestData->showCommandGotoTsf050_DifferDenpyo()): ?>
    <li id="commandGotoTsf050_DifferDenpyo" class="text-button command-button">差分伝票<br/>登録</li>
<?php endif; ?>
<?php if ($Tsf050requestData->showCommandGotoTsf050_HenpinDenpyo()): ?>
    <li id="commandGotoTsf050_HenpinDenpyo" class="text-button command-button">返品伝票<br/>登録</li>
<?php endif; ?>
<?php if ($Tsf050requestData->showCommandGotoTsf050_ShiireDenpyo()): ?>
    <li id="commandGotoTsf050_ShiireDenpyo" class="text-button command-button">仕入伝票<br/>登録</li>
<?php endif; ?>
<?php if ($Tsf050requestData->isEditableHeader()): ?>
    <li id="commandUpdate" class="text-button command-button command-important">確定</li>
<?php endif; ?>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main <?= h($mainTitleClass); ?>"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>

<?php if (!$Tsf050requestData->isRegisterDifferHenpin()): ?>
    <div id="messageContainer_fixed">
        <div class="flexbox-center">
            <span id="messageText_fixed"
                  class="notice-message"><?= lfToBr(h($Tsf050requestData->unregisterMessage())); ?></span>
        </div>
    </div>
<?php endif; ?>

<div id="messageContainer_header" class="display-none">
    <div class="flexbox-center">
        <span id="messageText_header"
              class="notice-message"><?= lfToBr(h($Tsf050requestData->editableMessage())); ?></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post', 'novalidate' => 'novalidate']); ?>
<div class="criteria-none-tab">
    <table id="denpyoHeader1Table" class="criteria-table">
        <tr id="oldTaxRateFlg">
            <td id="hacchuOrNouhinNo" colspan="4">
                <?php if ($Tsf050requestData->isModify() && $fixedSettingList['isSoftMeritUseful']): ?>
                    発注書兼納品書No：<?= h($headerData['発注書兼納品書番号'] > '0' ? $headerData['発注書兼納品書番号'] : ''); ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label old-tax-rate-flag display-none">
                旧税率ﾌﾗｸﾞ
            </td>
            <td class="cell-criteria-field old-tax-rate-flag display-none">
                <?php
                $nexTaxStartDatePrevDay = date_create($fixedSettingList['newTaxStartDate'])->modify('-1 day')->format(DateTimeUtility::DATE_JP);
                ?>
                <label>
                    <?= $this->AspitFood->checkbox('oldTaxRateFlag', [
                        'id'                               => 'oldTaxRateFlag',
                        'disabled'                         => !$Tsf050requestData->isEditableHeader() || $Tsf050requestData->isHenpinDenpyo(),
                        'val'                              => $headerData['旧税率ﾌﾗｸﾞ'],
                        'data-uriage-val'                  => $headerData['売上_旧税率ﾌﾗｸﾞ'],
                        'data-old-tax-rate'                => $fixedSettingList['oldTaxRate'],
                        'data-new-tax-rate'                => $fixedSettingList['newTaxRate'],
                        'data-new-tax-start-date'          => $fixedSettingList['newTaxStartDate'],
                        'data-new-tax-start-date-prev-day' => $nexTaxStartDatePrevDay,
                        'data-old-reduced-tax-rate'        => $fixedSettingList['oldReducedTaxRate'],
                        'data-new-reduced-tax-rate'        => $fixedSettingList['newReducedTaxRate'],
                        'data-reduced-tax-rate-start-date' => $fixedSettingList['reducedTaxRateStartDate'],
                    ]); ?><?= h($nexTaxStartDatePrevDay . '以前の消費税率を適用する'); ?>
                    <?php /* 日付は、[M_ｺﾝﾄﾛｰﾙ].[新消費税開始日]の前日 */ ?>
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                伝票番号
            </td>
            <td class="cell-criteria-field table-cell-right">
                <?php if ($Tsf050requestData->isDenpyoRegister()): ?>
                    *
                <?php else: ?>
                    <?= h($headerData['企業伝票番号']) ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">
                仕入先伝票番号
            </td>
            <td class="cell-criteria-field">
                <?php if ($headerData['発注日'] === '' && $headerData['仕入先伝票番号'] > '0' && !$Tsf050requestData->isDenpyoRegister()): ?>
                    <?= h($headerData['仕入先伝票番号']) ?>
                <?php endif; ?>
            </td>
            <?php if ($Tsf050requestData->isModify() || $isTenpo): ?>
                <td class="criteria-cell-label">
                    店舗名
                </td>
                <td class="cell-criteria-field">
                    <?= h($headerData['店舗名称']) ?>
                    <?= $this->AspitFood->hidden('tenpo', ['val' => $headerData['店舗CD']]); ?>
                </td>
            <?php else: ?>
                <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full']); ?>
                </td>
            <?php endif; ?>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                元伝票番号
            </td>
            <td id="motoDenpyoNoField" class="cell-criteria-field" colspan="3">
                <?php if ($Tsf050requestData->isDenpyoRegister()): ?>
                    <?php if (!$Tsf050requestData->isModify()): ?>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('motoDenpyoNo', 8, ['class' => 'numeric-8', 'value' => $headerData['元企業伝票番号']]); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div id="motoDenpyoNoText"
                                 class="number-text"><?= h($headerData['元企業伝票番号']); ?></div>
                            <?= $this->AspitFood->hidden('motoDenpyoNo', [
                                'id'  => 'motoDenpyoNo',
                                'val' => $headerData['元企業伝票番号'],
                            ]); ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= h($Tsf050requestData->denpyoNo()); ?>
                    <?php endif; ?>
                <?php else: ?>
                    <?= h($headerData['元企業伝票番号'] > '0' ? $headerData['元企業伝票番号'] : ''); ?>
                <?php endif; ?>
            </td>
            <?php if ($Tsf050requestData->isHenpinDenpyo()): ?>
                <td class="criteria-cell-label henpin-moto-ym display-none">
                    返品元年月
                </td>
                <td class="cell-criteria-field henpin-moto-ym display-none">
                    <?php if ($Tsf050requestData->isEditableHeader()): ?>
                        <?php $henpinMotoDate = ($Tsf050requestData->isModify() && $headerData['返品元年月'] !== '' ? $headerData['返品元年月'] . '/01' : $rangeYearList['seisanShiire']['date']) ?>
                        <?= $this->AspitFood->nengetsu('henpinMotoYM', $rangeYearList['henpinMoto']['minYear'], $rangeYearList['henpinMoto']['maxYear'], $henpinMotoDate, []); ?>
                    <?php else: ?>
                        <?php $henpinMotoYM = date_create($headerData['返品元年月'] !== '' ? $headerData['返品元年月'] . '/01' : $rangeYearList['seisanShiire']['date']); ?>
                        <span><?= h($henpinMotoYM->format('Y年n月')); ?></span>
                        <?= $this->AspitFood->hidden('henpinMotoYM', ['val' => $henpinMotoYM->format('Y/m')]); ?>
                    <?php endif; ?>
                    <input type="hidden" id="uriage_henpinMotoYM" value="<?= h($headerData["売上_返品元年月"]); ?>"/>
                </td>
            <?php endif; ?>
            <td class="criteria-cell-label">部門名</td>
            <td class="cell-criteria-field">
                <?php if ($Tsf050requestData->isModify()): ?>
                    <?= h($headerData['部門名称']); ?>
                    <?= $this->AspitFood->hidden('bumon', ['val' => $headerData['部門CD']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->select('bumon', [], ['class' => 'width-full']); ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                支払区分
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?php if ($Tsf050requestData->isModify()): ?>
                    <?= h($headerData['支払区分'] === '0' ? '買掛' : '現金'); ?>
                    <?= $this->AspitFood->hidden('paymentKubun', ['val' => $headerData['支払区分']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->select('paymentKubun', ['0' => '買掛', '1' => '現金'],
                        ['val' => h($headerData['支払区分'])]); ?>
                <?php endif; ?>
            </td>
            <?php if ($Tsf050requestData->isModify()): ?>
                <td class="criteria-cell-label">
                    仕入先名
                </td>
                <td class="cell-criteria-field">
                    <?= h($headerData['仕入先略称']) ?>
                    <?= $this->AspitFood->hidden('shiiresaki', ['val' => $headerData['仕入先CD']]); ?>
                </td>
            <?php else: ?>
                <td class="criteria-cell-label-search" id="shiiresakiSearchContainer">
                    <label>仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full']); ?>
                </td>
            <?php endif; ?>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                仕入日
            </td>
            <td id="shiireDateField" class="cell-criteria-field" colspan="3"
                data-nouhin-date="<?= $headerData['納品日']; ?>">
                <?php if ($Tsf050requestData->isModify()): ?>
                    <?php /*ラベル：仕入日（※！仕入伝票特有の表示方法。参考にしないこと！）*/
                    $ShiireDateList = Tsf050RequestData::formatDateList($rangeYearList['shiire']['date']);
                    ?>
                    <?php if ($ShiireDateList): ?>
                        <div class="flexbox-flex-start">
                            <div class="year-label"><?= h($ShiireDateList['year']); ?></div>
                            年
                            <div class="month-label"><?= h($ShiireDateList['month']); ?></div>
                            月
                            <div class="day-label"><?= h($ShiireDateList['day']); ?></div>
                            日
                            <div class="week-label"><?= h('(' . $ShiireDateList['week'] . ')'); ?></div>
                        </div>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('shiireDate', ['val' => $rangeYearList['shiire']['date']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->nengappi('shiireDate', $rangeYearList['shiire']['minYear'], $rangeYearList['shiire']['maxYear'], $rangeYearList['shiire']['date'], []); ?>
                <?php endif; ?>
            </td>
            <td class="criteria-cell-label">科目名</td>
            <td class="cell-criteria-field">
                <?php if (!$Tsf050requestData->isEditableHeader() || $Tsf050requestData->isHenpinOrDiffer()): ?>
                    <?= h($headerData['科目名称']); ?>
                    <?= $this->AspitFood->hidden('kamoku', ['val' => $headerData['科目CD']]); ?>
                <?php else: ?>
                    <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full']); ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                精算仕入日
            </td>
            <td id="seisanShiireDateField" class="cell-criteria-field"
                colspan="<?= $Tsf050requestData->isModify() ? '3' : '5'; ?>"
                data-uriage-date="<?= $headerData['売上日']; ?>"
                data-kaikake-shime-date="<?= $variableSettingList['kaikakeShimeDate']; ?>"
                data-zaiko-shime-getsudo="<?= $fixedSettingList['zaikoShime']['getsudo']; ?>"
                data-zaiko-shime-date-from="<?= $fixedSettingList['zaikoShime']['dateFrom']; ?>"
                data-zaiko-shime-date-to="<?= $fixedSettingList['zaikoShime']['dateTo']; ?>"
                data-kessan-day="<?= $fixedSettingList['zaikoShime']['kessanDay']; ?>"
                data-getsudo-flag="<?= $fixedSettingList['zaikoShime']['getsudoFlag']; ?>">
                <?php if ($Tsf050requestData->isEditableHeader()): ?>
                    <?= $this->AspitFood->nengappi('seisanShiireDate', $rangeYearList['seisanShiire']['minYear'], $rangeYearList['seisanShiire']['maxYear'], $rangeYearList['seisanShiire']['date'], []); ?>
                <?php else: ?>
                    <?php /*ラベル：精算仕入日（※！仕入伝票特有の表示方法。参考にしないこと！）*/
                    $seisanShiireDateList = Tsf050RequestData::formatDateList($rangeYearList['seisanShiire']['date']);
                    ?>
                    <?php if ($seisanShiireDateList): ?>
                        <div class="flexbox-flex-start">
                            <div class="year-label"><?= $seisanShiireDateList['year'] ?></div>
                            年
                            <div class="month-label"><?= $seisanShiireDateList['month'] ?></div>
                            月
                            <div class="day-label"><?= $seisanShiireDateList['day'] ?></div>
                            日
                            <div class="week-label"><?= h('(' . $seisanShiireDateList['week'] . ')'); ?></div>
                        </div>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('seisanShiireDate', ['val' => $rangeYearList['seisanShiire']['date']]); ?>
                <?php endif; ?>
            </td>
            <?php if ($Tsf050requestData->isModify()): ?>
                <td class="criteria-cell-label">
                    配送パターン
                </td>
                <td class="cell-criteria-field">
                    <?= h($headerData['配送ﾊﾟﾀｰﾝ名称']); ?>
                </td>
            <?php endif; ?>
        </tr>
        <?php if ($fixedSettingList['usefulDateUseKubun'] !== '0'): ?>
            <tr>
                <td class="criteria-cell-label">
                    使用日
                </td>
                <td class="cell-criteria-field" colspan="7">
                    <?= $this->AspitFood->nengappi('usefulDate', $rangeYearList['useful']['minYear'], $rangeYearList['useful']['maxYear'], $rangeYearList['useful']['date'], ['prependBlank' => true]); ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <?php
    $honbuColumnClass = !$isTenpo ? '' : 'display-none';
    $tenpoColumnClass = $isTenpo || $variableSettingList['fcKubun'] ? '' : 'display-none';
    $tenpoColumnLabel = !$isTenpo ? '店舗' : '';
    ?>
    <table id="denpyoHeader2Table" class="criteria-table">
        <tr>
            <td class="criteria-cell-label <?= h($honbuColumnClass); ?>">伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="kingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label <?= h($honbuColumnClass); ?>">伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="kingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label honbu-tax-label <?= h($honbuColumnClass); ?>">消費税</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="tax"></span>
            </td>
            <?php if (!$isTenpo): ?>
                <td id="taxRateDisplaySwitchLabel" class="criteria-cell-label"
                    rowspan="10">
                    <label><?= $this->AspitFood->checkbox('taxRateDisplaySwitch'); ?>税率毎に表示</label>
                </td>
            <?php endif; ?>
        </tr>
        <?php if ($Tsf050requestData->isShowIsanInfo()): /* ▼▼▼ 違算行 ▼▼▼ */ ?>
            <tr class="isan-info-header-row display-none">
                <td class="criteria-cell-label">伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_kingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label">伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_kingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label honbu-tax-label">消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tenpo-kingaku-line-top <?= h($tenpoColumnClass); ?>">
            <td class="criteria-cell-label"><?= h($tenpoColumnLabel); ?>伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tenpoKingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label"><?= h($tenpoColumnLabel); ?>伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tenpoKingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label tenpo-tax-label"><?= h($tenpoColumnLabel); ?>消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="tenpoTax"></span>
            </td>
            <?php if ($isTenpo): ?>
                <td id="taxRateDisplaySwitchLabel" class="criteria-cell-label"
                    rowspan="10">
                    <label><?= $this->AspitFood->checkbox('taxRateDisplaySwitch'); ?>税率毎に表示</label>
                </td>
            <?php endif; ?>
        </tr>
        <?php if ($Tsf050requestData->isShowIsanInfo()): /* ▼▼▼ 違算行 ▼▼▼ */ ?>
            <tr class="tenpo-kingaku-line-top isan-info-header-row display-none">
                <td class="criteria-cell-label">店舗伝票合計金額(税込)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tenpoKingakuIncludeTax"></span>
                </td>
                <td class="criteria-cell-label">店舗伝票合計金額(税抜)</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tenpoKingakuExcludeTax"></span>
                </td>
                <td class="criteria-cell-label tenpo-tax-label">店舗消費税</td>
                <td class="cell-criteria-field table-cell-right">
                    <span id="isan_tenpoTax"></span>
                </td>
            </tr>
        <?php endif; ?>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-tax-rate-title" colspan="6">標準税率対象</td>
        </tr>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-label-by-tax-rate <?= h($honbuColumnClass); ?>">伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="standard_kingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate <?= h($honbuColumnClass); ?>">伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="standard_kingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate <?= h($honbuColumnClass); ?>">消費税</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="standard_tax"></span>
            </td>
        </tr>
        <tr class="tax-rate-display-switch tenpo-kingaku-line display-none">
            <td class="criteria-cell-label-by-tax-rate"><?= h($tenpoColumnLabel); ?>伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tenpoKingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate"><?= h($tenpoColumnLabel); ?>伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tenpoKingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate"><?= h($tenpoColumnLabel); ?>消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="standard_tenpoTax"></span>
            </td>
        </tr>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-tax-rate-title" colspan="6">軽減税率対象</td>
        </tr>
        <tr class="tax-rate-display-switch display-none">
            <td class="criteria-cell-label-by-tax-rate <?= h($honbuColumnClass); ?>">伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="reduced_kingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate <?= h($honbuColumnClass); ?>">伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="reduced_kingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate <?= h($honbuColumnClass); ?>">消費税</td>
            <td class="cell-criteria-field table-cell-right <?= h($honbuColumnClass); ?>">
                <span id="reduced_tax"></span>
            </td>
        </tr>
        <tr class="tax-rate-display-switch tenpo-kingaku-line display-none">
            <td class="criteria-cell-label-by-tax-rate"><?= h($tenpoColumnLabel); ?>伝票合計金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tenpoKingakuIncludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate"><?= h($tenpoColumnLabel); ?>伝票合計金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tenpoKingakuExcludeTax"></span>
            </td>
            <td class="criteria-cell-label-by-tax-rate"><?= h($tenpoColumnLabel); ?>消費税</td>
            <td class="cell-criteria-field table-cell-right">
                <span id="reduced_tenpoTax"></span>
            </td>
        </tr>
    </table>
    <table id="denpyoHeader3Table"
           class="criteria-table <?= ($variableSettingList['remarksUseKubun'] || $fixedSettingList['isSoftMeritUseful']) ? '' : 'display-none'; ?>">
        <tr>
            <td class="criteria-cell-label">備考</td>
            <td class="cell-criteria-field">
                <?php if ($Tsf050requestData->isEditableHeader()): ?>
                    <div class="flexbox-flex-start">
                        <?php $remarksList = $fixedSettingList['remarksList']; ?>
                        <?= $this->AspitFood->select('remarksList', $remarksList, ['class' => $remarksList ? '' : 'display-none', 'empty' => true]); ?>
                        <?= $this->AspitFood->text('header_remarks', 100, ['val' => $headerData['備考'], 'class' => 'width-full']); ?>
                    </div>
                <?php else: ?>
                    <?= h($headerData['備考']); ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">備考(仕入先)</td>
            <td class="cell-criteria-field">
                <?= h($headerData['仕入先備考']) ?>
            </td>
        </tr>
    </table>
    <?php
    //★伝票ヘッダ情報・ココマデ
    ?>
    <?php if (!$Tsf050requestData->isDenpyoRegister() && $Tsf050requestData->isEditableMeisai()): ?>
        <div id="buttonArea" class="flexbox-flex-start">

            <?php if ($Tsf050requestData->isShowResetDenpyo()): ?>
                <div id="actionResetDenpyo" class="text-button action-button">
                    伝票取消
                </div>
            <?php endif; ?>
            <?php if ($Tsf050requestData->isShowIsanInfo()): ?>
                <div id="actionModify_ClearIsan" class="text-button action-button">
                    違算消込
                </div>
                <?= $this->AspitFood->hidden('isIsanClearing', ['val' => '0']) ?>
            <?php endif; ?>
            <div id="buttonDescription">
                （各ボタンの詳細な説明は画面下部に表示）
            </div>
            <?php if ($Tsf050requestData->isShowIsanInfo()): ?>
                <div id="actionShowIsanInfo" class="text-button action-button">
                    <span>違算情報</span>
                    <span id="isanShowButtonToggleText">表示</span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php
    //★伝票明細情報・ココカラ
    ?>
    <table id="denpyoMeisaiTable" class="detail-table">
        <thead id="denpyoMeisaiHeader"
               data-shime-day="<?= $variableSettingList['shimeDay']; ?>"
               data-sum-hasu-shori="<?= $variableSettingList['sumHasuShori']; ?>"
               data-sum-hasu-digit="<?= $variableSettingList['sumHasuDigit']; ?>"
               data-tax-hasu-shori="<?= $variableSettingList['taxHasuShori']; ?>"
               data-tax-hasu-digit="<?= $variableSettingList['taxHasuDigit']; ?>"
               data-tax-calculate-method="<?= $variableSettingList['taxCalculateMethod']; ?>"
               data-tax-calculate-switch-getsudo="<?= $variableSettingList['taxCalculateSwitchGetsudo']; ?>">
        <tr>
            <td class="criteria-cell-top font-bold">
                伝票食材情報
            </td>
            <?php if (!$Tsf050requestData->isModify()): ?>
                <td id="kigyoShokuzaiAddContainer" colspan="3">
                    <div id="actionAddRow" class="action-button text-button">
                        追加食材選択
                        <?php $this->addSearchLayerList('kigyoShokuzai'); ?>
                        <?= $this->AspitFood->hidden('kigyoShokuzai', []); ?>
                        <?= $this->AspitFood->hidden('kigyoShokuzaiName', []); ?>
                    </div>
                </td>
            <?php else: //ダミー ?>
                <td colspan="3"></td>
            <?php endif; ?>
            <td class="table-cell-left font-bold" colspan="99"><?php /* 可変対応 */ ?>
                <?php if ($Tsf050requestData->isEditableMeisai() && !$isTenpo): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('modifyTanka', [
                            'id'      => 'modifyTanka',
                            'checked' => false
                        ]); ?>単価を修正する
                    </label>
                <?php endif; ?>
            </td>
        </tr>
        <?php
        $isShowSummaryName = Tsf050RequestData::isShowSummaryName($variableSettingList['summaryUseKubun'], $fixedSettingList['isSoftMeritUseful'], $Tsf050requestData->isModify());
        $isShowSummaryText = Tsf050RequestData::isShowSummaryText($variableSettingList['summaryUseKubun'], $fixedSettingList['isSoftMeritUseful'], $Tsf050requestData->isModify());
        ?>
        <tr>
            <td class="shokuzai-name">食材名</td>
            <td class="kikaku">規格</td>
            <td class="shiire-amount">仕入数量</td>
            <td class="shiire-unit-name">仕入単位</td>
            <td class="honbu-tanka <?= h($honbuColumnClass); ?>">仕入単価</td>
            <td class="honbu-kingaku <?= h($honbuColumnClass); ?>">金額</td>
            <td class="tenpo-tanka tenpo-column <?= h($tenpoColumnClass); ?>"><?= h(!$isTenpo ? '店舗単価' : '仕入単価'); ?></td>
            <td class="tenpo-kingaku tenpo-column <?= h($tenpoColumnClass); ?>"><?= h(!$isTenpo ? '店舗金額' : '金額'); ?></td>
            <td class="irisu-amount">入数</td>
            <td class="hacchu-amount">発注数</td>
            <td class="hacchu-unit-name">発注単位</td>
            <td class="tax-rate-name">税率区分</td>
            <td class="shokuzai-code">食材コード</td>
            <td class="remarks">出荷明細備考</td>
            <?php if ($fixedSettingList['isSoftMeritUseful']): ?>
                <td class="conduct-date">実施日</td>
                <td class="provide-time">提供時間</td>
                <td class="food-type-name">食種</td>
                <td class="cooking-name">料理名</td>
            <?php endif; ?>
            <?php if ($isShowSummaryName): ?>
                <td class="summary-name">摘要名称</td>
            <?php endif; ?>
            <?php if ($isShowSummaryText): ?>
                <td class="summary-text">摘要文言</td>
            <?php endif; ?>
            <?php if (!$Tsf050requestData->isModify()): ?>
                <td class="button">行削除</td>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($meisaiDataList as $key => $meisaiData): ?>
            <?php
            $xIdx = $key + 1;
            $shokuzaiNameClass = ($meisaiData['取扱終了日'] !== '9999/99/99' && date_create($meisaiData['取扱終了日']) < date_create($rangeYearList['shiire']['date'])) ? 'use-end-date-color' : '';
            ?>
            <tr id="denpyoMeisaiRow_<?= h($xIdx); ?>" class="denpyo-meisai-row"
                data-add-flag="<?= h($meisaiData['追加済行ﾌﾗｸﾞ']); ?>"
                data-kigyo-shokuzai-code="<?= h($meisaiData['企業食材CD']); ?>"
                data-soubahin="<?= h($meisaiData['相場品区分']); ?>"
                data-shokuchi="<?= h($meisaiData['諸口区分']); ?>"
                data-use-start-date
                data-use-end-date="<?= h($meisaiData['取扱終了日']); ?>"
                data-row-index="<?= h($xIdx); ?>">
                <td class="shokuzai-name <?= h($shokuzaiNameClass); ?>">
                    <span><?= h($meisaiData['企業食材名称']) ?></span>
                    <?= $this->AspitFood->hidden('kigyoShokuzaiCode_' . $xIdx, ['val' => $meisaiData['企業食材CD'], 'class' => 'update-kigyo-shokuzai-code']); ?>
                    <?= $this->AspitFood->hidden('kigyoShokuzaiName_' . $xIdx, ['val' => $meisaiData['企業食材名称'], 'class' => 'update-kigyo-shokuzai-name']); ?>
                </td>
                <td class="kikaku">
                    <?= h($meisaiData['規格']) ?>
                </td>
                <td class="shiire-amount">
                    <?php $shiireAmount = (!$Tsf050requestData->isDenpyoRegister() && $meisaiData['仕入数量'] ? number_format($meisaiData['仕入数量'], 3) : ''); ?>
                    <?php if ($Tsf050requestData->isEditableMeisai()): ?>
                        <?php $attributes = [
                            'val'            => $shiireAmount,
                            'data-row-index' => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('shiireAmount_' . $xIdx, 13, array_merge(
                                ['class' => 'numeric-13 ' . ($meisaiData['追加済行ﾌﾗｸﾞ'] ? '' : 'display-none')],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area <?= $meisaiData['追加済行ﾌﾗｸﾞ'] ? '' : 'display-none'; ?>">
                                <div id="shiireAmountText_<?= h($xIdx); ?>"
                                     class="number-text shiire-amount-text"><?= h($shiireAmount); ?></div>
                                <?= $this->AspitFood->hidden('shiireAmount_' . $xIdx, array_merge(
                                    ['id' => 'shiireAmount_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= h($shiireAmount); ?>
                        <?= $this->AspitFood->hidden('shiireAmount_' . $xIdx, ['val' => $shiireAmount]); ?>
                    <?php endif; ?>
                </td>
                <td class="shiire-unit-name">
                    <?= h($meisaiData['仕入単位']) ?>
                </td>
                <td class="honbu-tanka <?= h($honbuColumnClass); ?>">
                    <?php $honbuTanka = Tsf050RequestData::formatBaika($meisaiData['仕入単価']); ?>
                    <div class="label-honbu-tanka">
                        <span><?= h($honbuTanka); ?></span>
                    </div>
                    <div class="text-honbu-tanka display-none">
                        <?php $attributes = [
                            'val'                => $honbuTanka,
                            'data-default-value' => $honbuTanka,
                            'data-master-value'  => Tsf050RequestData::formatBaika($meisaiData['本部売価']),
                            'data-soubahin'      => $meisaiData['相場品区分'],
                            'data-shokuchi'      => $meisaiData['諸口区分'],
                            'data-tax'           => $meisaiData['消費税区分'],
                            'data-tax-rate'      => $meisaiData['消費税率区分'],
                            'data-row-index'     => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('textHonbuTanka_' . $xIdx, 12, array_merge(
                                ['class' => 'numeric-12'],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area display-none">
                                <div id="textHonbuTankaText_<?= h($xIdx); ?>"
                                     class="number-text text-honbu-tanka-text"><?= h($honbuTanka); ?></div>
                                <?= $this->AspitFood->hidden('textHonbuTanka_' . $xIdx, array_merge(
                                    ['id' => 'textHonbuTanka_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="invoice-honbu-tanka">
                        <span></span>
                    </div>
                </td>
                <td class="honbu-kingaku <?= h($honbuColumnClass); ?>">
                    <span><?= h($meisaiData['仕入金額']); ?></span>
                </td>
                <td class="tenpo-tanka tenpo-column <?= h($tenpoColumnClass); ?>">
                    <?php $tenpoTanka = Tsf050RequestData::formatBaika($meisaiData['店舗仕入単価']); ?>
                    <div class="label-tenpo-tanka">
                        <span><?= h($tenpoTanka); ?></span>
                    </div>
                    <div class="text-tenpo-tanka display-none">
                        <?php $attributes = [
                            'val'                                  => $tenpoTanka,
                            'data-default-value'                   => $tenpoTanka,
                            'data-master-value'                    => Tsf050RequestData::formatBaika($meisaiData['店舗売価']),
                            'data-soubahin'                        => $meisaiData['相場品区分'],
                            'data-shokuchi'                        => $meisaiData['諸口区分'],
                            'data-use-vm-tanka'                    => $meisaiData['VM単価の使用判断'],
                            'data-up-rate'                         => $meisaiData['UP率'],
                            'data-up-kingaku'                      => $meisaiData['UP額'],
                            'data-hasu-method'                     => $meisaiData['端数処理区分'],
                            'data-hasu-digit'                      => $meisaiData['端数桁数'],
                            'data-tenpo-baika-for-calculate'       => Tsf050RequestData::formatBaika($meisaiData['店舗売価_本部単価連動用']),
                            'data-tenpo-tanka-kubun-for-calculate' => $meisaiData['店舗単価適用区分_本部単価連動用'],
                            'data-row-index'                       => $xIdx,
                        ]; ?>
                        <?php if ($this->isPc()): ?>
                            <?= $this->AspitFood->text('textTenpoTanka_' . $xIdx, 12, array_merge(
                                ['class' => 'numeric-12'],
                                $attributes
                            )); ?>
                        <?php else: ?>
                            <?php /* ソフトウェアキーボード */ ?>
                            <div class="software-keyboard-area display-none">
                                <div id="textTenpoTankaText_<?= h($xIdx); ?>"
                                     class="number-text text-tenpo-tanka-text"><?= h($tenpoTanka); ?></div>
                                <?= $this->AspitFood->hidden('textTenpoTanka_' . $xIdx, array_merge(
                                    ['id' => 'textTenpoTanka_' . $xIdx],
                                    $attributes
                                )); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="invoice-tenpo-tanka">
                        <span></span>
                    </div>
                </td>
                <td class="tenpo-kingaku tenpo-column <?= h($tenpoColumnClass); ?>">
                    <span><?= h($meisaiData['店舗仕入金額']) ?></span>
                </td>
                <td class="irisu-amount">
                    <?= h($meisaiData['発注入数'] > '' ? (float)$meisaiData['発注入数'] : ''); /* nullの場合も空欄表示。 */ ?>
                </td>
                <td class="hacchu-amount">
                    <?= h($meisaiData['発注数量'] !== '' ? (float)$meisaiData['発注数量'] : ''); ?>
                </td>
                <td class="hacchu-unit-name">
                    <?= h($meisaiData['発注単位']) ?>
                </td>
                <td class="tax-rate-name">
                    <?= h($meisaiData['消費税率区分名称']) ?>
                </td>
                <td class="shokuzai-code">
                    <?= h($meisaiData['企業食材CD']) ?>
                </td>
                <td class="remarks">
                    <?= h($meisaiData['明細備考']) ?>
                </td>
                <?php if ($fixedSettingList['isSoftMeritUseful']): ?>
                    <td class="conduct-date">
                        <?php $fieldPrefix = 'conductDate_' . $xIdx; ?>
                        <?php if ($Tsf050requestData->isModify()): ?>
                            <?= ($meisaiData['実施日'] > '' ? date_create($meisaiData['実施日'])->format('m/d') : ''); ?>
                            <?= $this->AspitFood->hidden($fieldPrefix, ['val' => $meisaiData['実施日']]); ?>
                        <?php else: ?>
                            <?php /* 実施日カレンダー　ラベルのMM/DD形式 */
                            $conductDate = date_create('today')->format(DateTimeUtility::DATE);
                            ?>
                            <div class="conduct-date-calender display-none" data-field-prefix="<?= h($fieldPrefix); ?>">
                                <span id="<?= h($fieldPrefix) ?>_MD">
                                    <?= h(date_create($conductDate)->format('m/d')); ?>
                                </span>
                                <?= $this->AspitFood->hiddenNengappi($fieldPrefix, $conductDate); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="provide-time">
                        <?php if ($Tsf050requestData->isModify()): ?>
                            <?= h($meisaiData['提供時間名称']); ?>
                            <?= $this->AspitFood->hidden('provideTime_' . $xIdx, ['val' => $meisaiData['提供時間CD']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('provideTime_' . $xIdx, $fixedSettingList['provideTimeList'], ['class' => 'width-full display-none']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="food-type-name">
                        <?php if ($Tsf050requestData->isModify()): ?>
                            <?= h($meisaiData['食種名']); ?>
                            <?= $this->AspitFood->hidden('foodTypeName_' . $xIdx, ['val' => $meisaiData['食種名']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->text('foodTypeName_' . $xIdx, 30, ['class' => 'width-full display-none']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="cooking-name">
                        <?php if ($Tsf050requestData->isModify()): ?>
                            <?= h($meisaiData['料理名']); ?>
                            <?= $this->AspitFood->hidden('cookingName_' . $xIdx, ['val' => $meisaiData['料理名']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->text('cookingName_' . $xIdx, 60, ['class' => 'width-full display-none']); ?>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <?php if ($isShowSummaryName): ?>
                    <td class="summary-name">
                        <?= h($meisaiData['摘要名称']) ?>
                    </td>
                <?php endif; ?>
                <?php if ($isShowSummaryText): ?>
                    <td class="summary-text">
                        <?= h($meisaiData['摘要文言']) ?>
                    </td>
                <?php endif; ?>
                <?php if (!$Tsf050requestData->isModify()): ?>
                    <td class="button">
                        <div class="text-button action-button action-delete-row" data-row-index="<?= h($xIdx) ?>">
                            行削除
                        </div>
                    </td>
                <?php endif; ?>
            </tr>
            <?php if ($Tsf050requestData->isShowIsanInfo() && $meisaiData['追加済行ﾌﾗｸﾞ']): /* ▼▼▼　違算行 ▼▼▼　*/ ?>
                <tr class="isan-info-meisai-row display-none"
                    data-tax="<?= $meisaiData['売上_消費税区分']; ?>"
                    data-tax-rate="<?= $meisaiData['売上_消費税率区分']; ?>">
                    <td class="shokuzai-name">
                        <?php if ($meisaiData['売上_消費税区分'] !== $meisaiData['仕入_消費税区分'] || $meisaiData['売上_消費税率区分'] !== $meisaiData['仕入_消費税率区分']): ?>
                            <span class="isan-info-difference">消費税設定に差異があります</span>
                        <?php endif; ?>
                    </td>
                    <td></td>
                    <td class="shiire-amount">
                        <span
                                class="<?= $getIsanInfoClass($meisaiData['売上数量'], $meisaiData['仕入数量']); ?>"><?= number_format($meisaiData['売上数量'], 3); ?></span>
                    </td>
                    <td></td>
                    <td class="honbu-tanka <?= h($honbuColumnClass); ?>">
                        <span
                                class="<?= $getIsanInfoClass($meisaiData['売上単価'], $meisaiData['仕入単価']); ?>"><?= Tsf050RequestData::formatBaika($meisaiData['売上単価']); ?></span>
                    </td>
                    <td class="honbu-kingaku <?= h($honbuColumnClass); ?>">
                        <span><?= number_format($meisaiData['売上金額'], 0); ?></span>
                    </td>
                    <td class="tenpo-tanka <?= h($tenpoColumnClass); ?>">
                        <span
                                class="<?= $getIsanInfoClass($meisaiData['店舗売上単価'], $meisaiData['店舗仕入単価']); ?>"><?= Tsf050RequestData::formatBaika($meisaiData['店舗売上単価']); ?></span>
                    </td>
                    <td class="tenpo-kingaku <?= h($tenpoColumnClass); ?>">
                        <span><?= number_format($meisaiData['店舗売上金額'], 0); ?></span>
                    </td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <?php if ($fixedSettingList['isSoftMeritUseful']): ?>
                        <td class="conduct-date">
                            <span
                                    class="<?= $getIsanInfoClass($meisaiData['売上_実施日'], $meisaiData['実施日']); ?>"><?= ($meisaiData['売上_実施日'] > '' ? date_create($meisaiData['売上_実施日'])->format('m/d') : ''); ?></span>
                        </td>
                        <td class="provide-time">
                            <span
                                    class="<?= $getIsanInfoClass($meisaiData['売上_提供時間CD'], $meisaiData['提供時間CD']); ?>"><?= $meisaiData['売上_提供時間名称']; ?></span>
                        </td>
                        <td class="food-type-name">
                            <span
                                    class="<?= $getIsanInfoClass($meisaiData['売上_食種名'], $meisaiData['食種名']); ?>"><?= $meisaiData['売上_食種名']; ?></span>
                        </td>
                        <td class="cooking-name">
                            <span
                                    class="<?= $getIsanInfoClass($meisaiData['売上_料理名'], $meisaiData['料理名']); ?>"><?= $meisaiData['売上_料理名']; ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($isShowSummaryName): ?>
                        <td></td>
                    <?php endif; ?>
                    <?php if ($isShowSummaryText): ?>
                        <td></td>
                    <?php endif; ?>
                    <?php if (!$Tsf050requestData->isModify()): ?>
                        <td></td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    //★伝票明細情報・ココマデ
    ?>
    <div id="descriptionArea">
        <?php if ($Tsf050requestData->isShowResetDenpyo()): ?>
            <div class="flexbox-flex-start">
                <span class="column">伝票取消</span>
                <span class="separator">：</span>
                <span class="detail">数量を0にします</span>
            </div>
        <?php endif; ?>
        <?php if ($Tsf050requestData->isShowIsanInfo()): ?>
            <div class="flexbox-flex-start">
                <span class="column">違算消込</span>
                <span class="separator">：</span>
                <span class="detail">精算仕入日、仕入数量、仕入単価に出荷情報を反映させます</span>
            </div>
        <?php endif; ?>
        <?php if ($Tsf050requestData->showCommandGotoTsf050_DifferDenpyo()): ?>
            <div class="flexbox-flex-start">
                <span class="column">差分伝票登録</span>
                <span class="separator">：</span>
                <span class="detail">追加など変更があった場合に差分の伝票を作成します</span>
            </div>
        <?php endif; ?>
        <?php if ($Tsf050requestData->showCommandGotoTsf050_HenpinDenpyo()): ?>
            <div class="flexbox-flex-start">
                <span class="column">返品伝票登録</span>
                <span class="separator">：</span>
                <span class="detail">赤伝票の作成を行います</span>
            </div>
        <?php endif; ?>
        <div class="flexbox-flex-start">
            <div class="denpyo-sample use-end-date-color"></div>
            <span class="separator">：</span>
            <span class="detail">仕入日時点で取扱が終了している食材です</span>
        </div>
    </div>
</div>

<?php /* ▽遷移元画面からの引継値 */ ?>
<?= $this->AspitFood->hidden('requestMode', ['val' => $Tsf050requestData->requestMode()]); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => $Tsf050requestData->kigyoCode()]); ?>
<?= $this->AspitFood->hidden('isModify', ['val' => $Tsf050requestData->isModify()]); ?>
<?= $this->AspitFood->hidden('denpyoKubun', ['val' => $Tsf050requestData->denpyoKubun()]); ?>
<?= $this->AspitFood->hidden('denpyoNo', ['val' => $Tsf050requestData->denpyoNo()]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ メッセージコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <div id="messageText" class="notice-message"></div>
    </div>
    <div class="flexbox-center">
        <div id="messageText_info" class="notice-message"></div>
    </div>
    <div id="continueButtonContainer" class="display-none">
        <div class="flexbox-center">
            <div id="actionGotoTsf050_ModifyDenpyo" class="continue-button text-button">修正を行う</div>
            <?php if ($Tsf050requestData->showActionPreviewPdf()): ?>
                <div id="actionPreviewPdf" class="continue-button text-button">
                    <span><?= ($Tsf050requestData->isRegisterHenpinDenpyo() ? '返品' : '納品'); ?>明細書を出力する</span>
                </div>
            <?php endif; ?>
            <div id="actionGotoTsf050_ShiireDenpyoContinue" class="continue-button text-button">続けて新規伝票登録を行う</div>
            <?php if ($Tsf050requestData->showActionGoBack()): ?>
                <div id="actionGoBack" class="continue-button text-button">一覧に戻る</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /*▲▲▲ メッセージコンテンツ部分 ▲▲▲*/ ?>

<?php /*▼▼▼ Tsf040遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTsf040Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tsf040', 'prefix' => 'food/shiire', '_base' => false]) . $Tsf050requestData->fcmodeForUrl()]); ?>
<input type="hidden" name="fcmode" value="<?= h($Tsf050requestData->fcmode()); ?>">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tsf040遷移画面用フォーム ▲▲▲*/ ?>
<?php /*▼▼▼ Tsf050遷移画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTsf050Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'tsf050', 'prefix' => 'food/shiire', '_base' => false]) . $Tsf050requestData->fcmodeForUrl()]); ?>
<input type="hidden" name="fcmode" value="<?= h($Tsf050requestData->fcmode()); ?>">
<input type="hidden" name="kigyoCode" value="<?= h($Tsf050requestData->kigyoCode()); ?>">
<input type="hidden" name="denpyoNo" value="<?= h($Tsf050requestData->denpyoNo()); ?>">
<input type="hidden" name="requestMode" value="<?= h($Tsf050requestData->requestMode()); ?>">
<input type="hidden" name="denpyoKubun" value="<?= h($Tsf050requestData->denpyoKubun()); ?>">
<input type="hidden" name="tenpoCode" value="<?= h($Tsf050requestData->tenpoCode()); ?>">
<input type="hidden" name="bumonCode" value="<?= h($Tsf050requestData->bumonCode()); ?>">
<input type="hidden" name="shiiresakiCode" value="<?= h($Tsf050requestData->shiiresakiCode()); ?>">
<input type="hidden" name="kamokuCode" value="<?= h($Tsf050requestData->kamokuCode()); ?>">
<input type="hidden" name="shiireDate" value="<?= h($Tsf050requestData->shiireDate()); ?>">
<input type="hidden" name="seisanShiireDate" value="<?= h($Tsf050requestData->seisanShiireDate()); ?>">
<input type="hidden" name="usefulDate" value="<?= h($Tsf050requestData->usefulDate()); ?>">
<input type="hidden" name="isShiireNew" value="<?= h($Tsf050requestData->isShiireNew() ? '1' : '0'); ?>">
<input type="hidden" name="popup" value="<?= h($isPopup); ?>">
<input type="hidden" name="paymentKubun" value="">
<input type="hidden" name="oldTaxRateFlag" value="">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tsf050遷移画面用フォーム ▲▲▲*/ ?>
<?php /*▼▼▼ Tmfk20ポップアップ画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTmfk20Form', 'type' => 'post', 'target' => 'windowTmfk20', 'url' => AspitPath::getBaseUrlOfAsp() . '/food/tm_order/tmfk20/default.asp']); ?>
<input type="hidden" name="hidStartMode" value="2">
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ Tmfk20ポップアップ画面用フォーム ▲▲▲*/ ?>

<?php /* 消費税計算用JSの追加 */ ?>
<?php $this->addModuleJsList('Juchu', 'Calculator'); ?>
