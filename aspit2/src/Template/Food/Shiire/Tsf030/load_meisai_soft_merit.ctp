<?php
//インポート
use App\Common\Item\PagingItem;
use App\Controller\Food\Shiire\Item\Tsf030Define;
use App\View\AspitFoodView;

/**
 * 「未検品一覧」の明細画面(ソフメリ専用)のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $denpyoTotalData
 * @var PagingItem    $pagingData
 * @var array         $summaryData
 * @var array         $settingList
 * @var array         $provideTimeList
 * @var bool          $isTenpo
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

/**
 * 行の背景色指定classを判定する
 *
 * @param array $row レコードデータ
 * @return string class名
 */
$bgClassFunc = function ($row): string {
    if ($row['買掛締ﾌﾗｸﾞ'] === '1') {
        $class = 'notUpdate';
    } else if ($row['出荷確定ﾌﾗｸﾞ'] === '1') {
        $class = '';
    } else {
        $class = 'notShipped';
    }
    return $class;
};

/**
 * 小数のフォーマット（nullを考慮）
 *
 * @param string $value 値
 * @param int    $digit 小数位の桁数
 * @return string 値
 */
$decimalFormatFunc = function ($value, $digit = 3): string {
    if ($value !== null && $value !== '') {
        $value = str_replace(',', '', $value);
        return number_format((float)$value, $digit, '.', '');
    } else {
        return '';
    }
};

/**
 * 発注書兼納品書番号表示のフォーマット
 * （0の場合は空文字にする）
 *
 * @param string $value 値
 * @return string 値
 */
$hacchuAndNouhinFormatFunc = function ($value): string {
    return ($value !== '0') ? $value : '';
};

/**
 * 入数のフォーマット
 * （小数の桁数が不定）
 *
 * @param string $value 値
 * @return string 表示用文字列
 */
$irisuFormatFunc = function ($value): string {
    return number_format_trim_zero($value, 4);
};

/**
 * 金額表示（nullを考慮）
 *
 * @param string $value 値
 * @return string 表示用文字列
 */
$numberFormatFunc = function ($value): string {
    if ($value !== null) {
        return number_format($value);
    } else {
        return '';
    }
};
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="totalKingakuArea">
        <?php if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO): ?>
            <?php if ($requestData['display_taxExcluded'] === '1'): ?>
                <span>合計金額（税抜）：<?= h(number_format($denpyoTotalData['伝票合計金額_税抜'])); ?></span>
            <?php endif; ?>
            <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
                <span>合計金額（内税込）：<?= h(number_format($denpyoTotalData['伝票合計金額_内税込'])); ?></span>
            <?php endif; ?>
            <?php if ($requestData['display_taxIncluded'] === '1'): ?>
                <span>合計金額（税込）：<?= h(number_format($denpyoTotalData['伝票合計金額_税込'])); ?></span>
            <?php endif; ?>
        <?php else: ?>
            合計金額：<span
                    id="denpyoTotalKingaku"><?= h(number_format($requestData['denpyoTotalKingaku_changed'])); ?></span>
            <?= $this->AspitFood->hidden('denpyoTotalKingaku_changed',
                ['val' => h($requestData['denpyoTotalKingaku_changed'])]); ?>
        <?php endif; ?>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div id="toggle-checkbox-button-area" class="flexbox-flex-start">
            <?= $this->AspitPaginator->toggle_checkbox_on('', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('', 'loadMeisai_'); ?>
        </div>
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <?php if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO): ?>
        <div id="detailArea_loadMeisai_soft_merit">
            <?php // 表示方法：発注書兼納品書No単位 ?>
            <table id="detailTable_loadMeisai_softMerit" class="detail-table group-show">
                <thead>
                <tr>
                    <td class="kubun-short">検品<br>指定</td>
                    <td class="denpyo-no">発注書兼<br>納品書No</td>
                    <td class="kubun">発注<br>差異</td>
                    <td class="amount">明細行数</td>
                    <?php if ($requestData['display_taxExcluded'] === '1'): ?>
                        <td class="kingaku">合計金額<br>(税抜)</td>
                    <?php endif; ?>
                    <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
                        <td class="kingaku">合計金額<br>(内税込)</td>
                    <?php endif; ?>
                    <?php if ($requestData['display_taxIncluded'] === '1'): ?>
                        <td class="kingaku">合計金額<br>(税込)</td>
                    <?php endif; ?>
                    <td class="name">店舗名</td>
                    <td class="name">仕入先名</td>
                    <td class="date">仕入日</td>
                    <td class="text-long">備考</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php
                    $isShowKenpinCheckBox = ($row['買掛締ﾌﾗｸﾞ'] === '0' && $row['在庫締ﾌﾗｸﾞ'] === '0' && $row['伝票制御区分'] === '0');
                    ?>
                    <tr class="<?= h($bgClassFunc($row)); ?>">
                        <td class="table-cell-center">
                            <?php if ($isShowKenpinCheckBox): ?>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                                <?= $this->AspitFood->hidden('rowNumber_' . $key, ['val' => $row['明細表示行番号']]); ?>
                                <span><?= $this->AspitFood->checkbox('checkFlag_' . $key,
                                        ['class' => 'check', 'checked' => $row['検品指定ﾌﾗｸﾞ'], 'disabled' => $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] === '1']); ?></span>
                            <?php else: ?>
                                <span class="click-question-icon image-button"><?= $this->AspitFood->questionIcon(['gray' => true]) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell-right">
                            <span><?= h($hacchuAndNouhinFormatFunc($row['発注書兼納品書番号'])); ?></span>
                        </td>
                        <td class="table-cell-center">
                            <span><?= h($row['発注差異ﾌﾗｸﾞ'] === '1' ? '有' : ''); ?></span>
                        </td>
                        <td class="table-cell-right">
                            <span><?= h($row['明細行数']); ?></span>
                        </td>
                        <?php if ($requestData['display_taxExcluded'] === '1'): ?>
                            <td class="table-cell-right">
                                <span><?= h($numberFormatFunc($row['合計金額_税抜'])); ?></span>
                            </td>
                        <?php endif; ?>
                        <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
                            <td class="table-cell-right">
                                <span><?= h($numberFormatFunc($row['合計金額_内税込'])); ?></span>
                            </td>
                        <?php endif; ?>
                        <?php if ($requestData['display_taxIncluded'] === '1'): ?>
                            <td class="table-cell-right">
                                <span><?= h($numberFormatFunc($row['合計金額_税込'])); ?></span>
                            </td>
                        <?php endif; ?>
                        <td>
                            <span><?= h($row['店舗名']); ?></span>
                        </td>
                        <td>
                            <span><?= h($row['仕入先名']); ?></span>
                        </td>
                        <td class="table-cell-center">
                            <span><?= h(date_create($row['仕入日'])->format('m/d')); ?></span>
                        </td>
                        <td>
                            <span><?= h($row['備考']); ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?php // 明細単位 ?>
        <div id="detailArea_loadMeisai_soft_merit_meisai">
            <table id="detailTable_loadMeisai_softMerit" class="detail-table">
                <thead>
                <tr>
                    <td class="kubun-short">検品<br>指定</td>
                    <td class="denpyo-no">伝票番号</td>
                    <td class="name-long">食材名称</td>
                    <td class="text">規格</td>
                    <td class="amount">
                        <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                            仕入数量
                        <?php else: ?>
                            発注数量
                        <?php endif; ?>
                    </td>
                    <td class="kubun">
                        <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                            単価<br>単位
                        <?php else: ?>
                            発注<br>単位
                        <?php endif; ?>
                    </td>
                    <td class="kingaku">単価</td>
                    <td class="kingaku">金額</td>
                    <?php if (!$isTenpo && $summaryData['店舗単価列表示'] > 0): ?>
                        <td class="kingaku">店舗単価</td>
                        <td class="kingaku">店舗金額</td>
                    <?php endif; ?>
                    <td class="amount">入数</td>
                    <td class="amount">
                        <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                            発注数量
                        <?php else: ?>
                            仕入数量
                        <?php endif; ?>
                    </td>
                    <td class="kubun">
                        <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                            発注<br>単位
                        <?php else: ?>
                            単価<br>単位
                        <?php endif; ?>
                    </td>
                    <td class="time">提供時間</td>
                    <td class="name">ﾒｰｶｰ</td>
                    <td class="date-select">実施日</td>
                    <td class="name">食種</td>
                    <td class="name">料理名</td>
                    <td class="amount">税率区分</td>
                    <td class="text">食材ｺｰﾄﾞ</td>
                    <td class="text-long">出荷明細備考</td>
                    <td class="text-short">摘要</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <?php
                    $isShowKenpinCheckBox = ($row['買掛締ﾌﾗｸﾞ'] === '0' && $row['在庫締ﾌﾗｸﾞ'] === '0' && $row['伝票制御区分'] === '0');
                    ?>
                    <?php if (array_key_exists($key, $summaryData)): ?>
                        <tr>
                            <td class="tenpo-info-area" colspan="22">
                                <div class="flexbox-flex-start">
                                    <div>No.<?= h($hacchuAndNouhinFormatFunc($summaryData[$key]['発注書兼納品書番号'])); ?></div>
                                    <div>明細行数：<?= h($summaryData[$key]['明細行数']); ?></div>
                                    <div>合計金額：
                                        <?php if (!$isTenpo): ?>
                                            <span id="summaryTotalKingaku_<?= h($key) ?>"><?= h($numberFormatFunc($summaryData[$key]['伝票合計金額_内税込'])); ?></span>
                                        <?php else: ?>
                                            <span id="summaryTotalKingaku_<?= h($key) ?>"><?= h($numberFormatFunc($summaryData[$key]['店舗合計金額_内税込'])); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!$isTenpo && $row['FC区分'] === '1'): ?>
                                        <div>店舗合計金額：
                                            <span id="summaryTotalTenpoKingaku_<?= h($key) ?>"><?= h($numberFormatFunc($summaryData[$key]['店舗合計金額_内税込'])); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div>仕入先：<?= h($summaryData[$key]['仕入先名']); ?></div>
                                    <div>仕入日：<?= h(date_create($summaryData[$key]['仕入日'])->format('m/d')); ?></div>
                                    <div>店舗名：<?= h($summaryData[$key]['店舗名']); ?></div>
                                    <?php if ($summaryData[$key]['備考'] !== ''): ?>
                                        <div>備考：<?= h($summaryData[$key]['備考']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="table-cell-center">
                            <?php if ($isShowKenpinCheckBox): ?>
                                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                                <?= $this->AspitFood->hidden('rowNumber_' . $key, ['val' => $row['明細表示行番号']]); ?>

                                <span><?= $this->AspitFood->checkbox('checkFlag_' . $key,
                                        ['class' => 'check', 'checked' => $row['検品指定ﾌﾗｸﾞ'], 'disabled' => $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] === '1']); ?></span>
                                <?= $this->AspitFood->hidden('enabledRow_' . $key, ['val' => $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] !== '1']); ?>
                            <?php else: ?>
                                <span class="click-question-icon image-button"><?= $this->AspitFood->questionIcon(['gray' => true]) ?></span>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('denpyoKubun_' . $key, ['val' => $row['伝票区分']]); ?>
                            <?= $this->AspitFood->hidden('totalRoundingKubun_' . $key, ['val' => $row['合計端数処理区分']]); ?>
                            <?= $this->AspitFood->hidden('totalRoundingNumber_' . $key, ['val' => $row['合計端数桁数']]); ?>
                            <?= $this->AspitFood->hidden('taxRoundingKubun_' . $key, ['val' => $row['消費税端数処理区分']]); ?>
                            <?= $this->AspitFood->hidden('taxRoundingNumber_' . $key, ['val' => $row['消費税端数桁数']]); ?>
                        </td>
                        <td class="table-cell-center">
                            <span><?= h($row['伝票番号']); ?></span>
                            <?= $this->AspitFood->hidden('denpyoNo_' . $key, ['val' => $row['伝票番号']]); ?>
                            <?= $this->AspitFood->hidden('denpyoRowNo_' . $key, ['val' => $row['行番号']]); ?>
                        </td>
                        <?php
                        $cellBgClass = ($row['取扱終了ﾌﾗｸﾞ'] === '1') ? 'end' : '';
                        ?>
                        <td class="<?= $cellBgClass; ?>">
                            <span><?= h($row['企業食材名称']); ?></span>
                        </td>
                        <td>
                            <span><?= h($row['規格']); ?></span>
                        </td>
                        <td class="table-cell-right">
                            <?php if ($isShowKenpinCheckBox && ($row['検品指定ﾌﾗｸﾞ'] !== '1' || $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] !== '1')): ?>
                                <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                                    <?= $this->AspitFood->text('shiireQuantity_' . $key, 11,
                                        ['class' => 'quantity numeric-11 updateValue', 'val' => h($decimalFormatFunc($row['仕入数量']))]); ?>
                                <?php else: ?>
                                    <?= $this->AspitFood->text('hacchuQuantity_' . $key, 11,
                                        ['class' => 'quantity numeric-11 updateValue', 'val' => h($decimalFormatFunc($row['発注数量']))]); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                                    <span><?= h($decimalFormatFunc($row['仕入数量'])); ?></span>
                                <?php else: ?>
                                    <span><?= h($decimalFormatFunc($row['発注数量'])); ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell-center">
                            <?php
                            // 数量表示：単価単位
                            $value = ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA) ? $row['単価単位名称'] : $row['発注単位名称'];
                            ?>
                            <span><?= h($value); ?></span>
                        </td>
                        <td class="table-cell-right">
                            <?php if (!$isTenpo): ?>
                                <span><?= h($decimalFormatFunc($row['仕入単価'], 2)); ?></span>
                                <?= $this->AspitFood->hidden('shiireUnitKingaku_' . $key, ['val' => $row['仕入単価']]); ?>
                            <?php else: ?>
                                <span><?= h($decimalFormatFunc($row['店舗仕入単価'], 2)); ?></span>
                                <?= $this->AspitFood->hidden('shiireUnitKingaku_' . $key, ['val' => $row['店舗仕入単価']]); ?>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell-right">
                            <?php if (!$isTenpo): ?>
                                <span id="shiireKingaku_<?= h($key) ?>"><?= h(number_format($row['仕入金額'])); ?></span>
                            <?php else: ?>
                                <span id="tenpoShiireKingaku_<?= h($key) ?>"><?= h(number_format($row['店舗仕入金額'])); ?></span>
                            <?php endif; ?>
                        </td>
                        <?php if (!$isTenpo && $summaryData['店舗単価列表示'] > 0): ?>
                            <td class="table-cell-right">
                                <?php
                                $value = ($row['FC区分'] === '1') ? $row['店舗仕入単価'] : '';
                                ?>
                                <span><?= h($decimalFormatFunc($value, 2)) ?></span>
                                <?= $this->AspitFood->hidden('tenpoShiireUnitKingaku_' . $key, ['val' => $value]); ?>
                            </td>
                            <td class="table-cell-right">
                                <?php
                                $value = ($row['FC区分'] === '1') ? number_format($row['店舗仕入金額']) : '';
                                ?>
                                <span id="tenpoShiireKingaku_<?= h($key) ?>"><?= h($value); ?></span>
                            </td>
                        <?php endif; ?>
                        <td class="table-cell-right">
                            <span><?= h($irisuFormatFunc($row['入数'])); ?></span>
                            <?= $this->AspitFood->hidden('irisu_' . $key, ['val' => $row['入数']]); ?>
                        </td>
                        <td class="table-cell-right">
                            <?php if ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA): // 数量表示：単価単位 ?>
                                <span><?= h($decimalFormatFunc($row['発注数量'])); ?></span>
                                <?= $this->AspitFood->hidden('hacchuQuantity_' . $key, ['val' => $row['発注数量']]); ?>
                            <?php else: ?>
                                <span id="label_shiireQuantity_<?= h($key) ?>"><?= h($decimalFormatFunc($row['仕入数量'])); ?></span>
                                <?= $this->AspitFood->hidden('shiireQuantity_' . $key, ['val' => $row['仕入数量']]); ?>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell-center">
                            <?php
                            // 数量表示：単価単位
                            $value = ($requestData['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA) ? $row['発注単位名称'] : $row['単価単位名称'];
                            ?>
                            <span><?= h($value); ?></span>
                        </td>
                        <td class="table-cell-center">
                            <?php if ($isShowKenpinCheckBox && $row['発注日'] === '' && $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] === '0'): ?>
                                <?= $this->AspitFood->select('provideTime_' . $key, $provideTimeList,
                                    ['class' => 'updateValue', 'val' => $row['提供時間CD']]); ?>
                            <?php else: ?>
                                <span><?= h($row['提供時間名称']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell-center">
                            <span><?= h($row['ﾒｰｶｰ']); ?></span>
                        </td>
                        <td>
                            <?php $date = ($row['実施日'] !== '') ? date_create($row['実施日'])->format('m/d') : ''; ?>
                            <?php if ($isShowKenpinCheckBox && $row['発注日'] === '' && $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] === '0'): ?>
                                <?php
                                $fieldPrefix = 'targetUseDate_' . $key;
                                ?>
                                <span id="<?= $fieldPrefix; ?>_MD"><?= h($date); ?></span>
                                <?= $this->AspitFood->hiddenNengappi($fieldPrefix, $row['実施日']); ?>
                            <?php else: ?>
                                <span><?= h($date); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isShowKenpinCheckBox && $row['発注日'] === '' && $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] === '0'): ?>
                                <?= $this->AspitFood->text('foodKindName_' . $key, 30,
                                    ['class' => 'updateValue', 'val' => h($row['食種名'])]); ?>
                            <?php else: ?>
                                <span><?= h($row['食種名']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isShowKenpinCheckBox && $row['発注日'] === '' && $row['検品ﾌﾗｸﾞ_ｻﾌﾞMF'] === '0'): ?>
                                <?= $this->AspitFood->text('menuName_' . $key, 60,
                                    ['class' => 'updateValue', 'val' => h($row['料理名'])]); ?>
                            <?php else: ?>
                                <span><?= h($row['料理名']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="table-cell-center">
                            <span><?= h($row['消費税率区分ラベル']); ?></span>
                        </td>
                        <td>
                            <span><?= h($row['企業食材CD']); ?></span>
                        </td>
                        <td>
                            <span><?= h($row['出荷明細備考']); ?></span>
                        </td>
                        <td class="table-cell-center">
                            <span><?= h($row['摘要'] > 0 ? '有' : ''); ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount', 'denpyoTotalKingaku_changed'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['checkFlag_', 'denpyoKubun_', 'totalRoundingKubun_', 'totalRoundingNumber_', 'taxRoundingKubun_', 'taxRoundingNumber_',
            'shiireQuantity_', 'hacchuQuantity_', 'shiireUnitKingaku_', 'tenpoShiireUnitKingaku_', 'irisu_',
            'provideTime_', 'targetUseDate_', 'foodKindName_', 'menuName_',
            'rowNumber_', 'checkFlag_', 'enabledRow_', 'checkFlagDefault_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_bottom" class="flexbox-flex-start">
        <div id="toggle-checkbox-button-area-bottom" class="flexbox-flex-start">
            <?= $this->AspitPaginator->toggle_checkbox_on('', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('', 'loadMeisai_bottom_'); ?>
        </div>
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>

    <div class="color-sample-container">
        <label class="meisai-cell-notUpdate"></label><span> 買掛締済、在庫締済、伝票制御等により現在更新処理ができない伝票です</span><br>
        <label class="meisai-cell-notShipped"></label><span> 受注側で未出荷（出荷確定処理がされていない）の伝票です</span><br>
        <?php if ($requestData['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI): ?>
            <label class="meisai-cell-end"></label><span> 仕入日時点で取扱が終了している食材です</span>
        <?php endif; ?>
    </div>

<?php endif; ?>
<?= $this->AspitFood->hidden('resultTotal', ['val' => $pagingData->total]); ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

