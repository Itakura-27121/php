<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 *「仕入伝票一覧」のスマートフォン用load_meisai.ctp とload_meisai_for_append.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $settingList
 * @var array         $row
 * @var string        $fcmode
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

$kenpinKubun = [0 => '', 1 => '委任', 2 => '初回', 3 => '発注分', 4 => '変更無'];
// 金額表示選択
$kingakuDisplay = [
    '税込'  => ($requestData['display_taxIncluded'] === '1'),
    '内税込' => ($requestData['display_uchizeiIncluded'] === '1'),
    '税抜'  => ($requestData['display_taxExcluded'] === '1'),
];

/**
 * 発注書兼納品書番号表示（0→空文字）
 *
 * @param string $value 値
 * @return string 表示用文字列
 */
$hacchuNouhinNoFormatFunc = function ($value): string {
    if ($value !== '0') {
        return $value;
    } else {
        return '';
    }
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

<table id="denpyoMeisaiTable_<?= $key ?>" class="denpyo-meisai-table criteria-table">
    <thead>
    <tr>
        <td class="criteria-cell-label" colspan="2">
            <div class="flexbox-space-between">
                <div class="denpyo-number-container flexbox-flex-start">
                    <div class="arrow-button arrow-right" data-key="<?= $key ?>"></div>
                    伝票番号：<?= h($row['企業伝票番号']) ?>
                </div>
                <div class="text-button action-goto-tsf050 link-text"
                     data-kigyo="<?= h($row['企業CD']); ?>"
                     data-number="<?= h($row['企業伝票番号']); ?>">
                    伝票表示
                </div>
            </div>
        </td>
    </tr>
    </thead>
    <tbody>
    <?php if ($fcmode === FcMode::FC_SER): ?>
        <tr>
            <td class="criteria-cell-label">企業名</td>
            <td class="cell-criteria-field">
                <?= h($row['企業略称']) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">店舗名</td>
        <td class="cell-criteria-field">
            <?= h($row['店舗名称']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">部門名</td>
        <td class="cell-criteria-field">
            <?= h($row['部門名称']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">仕入先名</td>
        <td class="cell-criteria-field">
            <?= h($row['仕入先略称']) ?>
        </td>
    </tr>
    <?php if ($settingList['発注書兼納品書No表示可否']): ?>
        <tr>
            <td class="criteria-cell-label">発注書兼<br>納品書No.</td>
            <td class="cell-criteria-field">
                <?= h($hacchuNouhinNoFormatFunc($row['発注書兼納品書番号'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">摘要</td>
        <td class="cell-criteria-field">
            <?= h($row['摘要設定'] > 0 ? '有' : ''); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">発注差異</td>
        <td class="cell-criteria-field">
            <?= h($row['差異ﾌﾗｸﾞ'] > 0 ? '有' : ''); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">自動</td>
        <td class="cell-criteria-field">
            <?= $kenpinKubun[$row['検品区分']]; ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">仕入日</td>
        <td class="cell-criteria-field">
            <?= h($row['仕入日']) ?>
        </td>
    </tr>
    <?php if ($kingakuDisplay['税抜']): ?>
        <tr>
            <td class="criteria-cell-label">仕入金額(税抜)</td>
            <td class="cell-criteria-field table-cell-right">
                <?= h($numberFormatFunc($row['仕入金額_税抜'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($kingakuDisplay['内税込']): ?>
        <tr>
            <td class="criteria-cell-label">仕入金額(内税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <?= h($numberFormatFunc($row['仕入金額_内税込'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($kingakuDisplay['税込']): ?>
        <tr>
            <td class="criteria-cell-label">仕入金額(税込)</td>
            <td class="cell-criteria-field table-cell-right">
                <?= h(number_format($row['仕入金額_税込'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="detail-item-row display-none">
        <td class="criteria-cell-label">配送ﾊﾟﾀｰﾝ名</td>
        <td class="cell-criteria-field">
            <?= h($row['配送ﾊﾟﾀｰﾝ名称']) ?>
        </td>
    </tr>
    <tr class="detail-item-row display-none">
        <td class="criteria-cell-label">仕入先伝票番号</td>
        <td class="cell-criteria-field">
            <?= h($row['仕入先伝票番号']) ?>
        </td>
    </tr>
    <?php if ($settingList['備考区分'] !== '0'): ?>
        <?php
        if ($row['備考_売上伝票'] !== '') {
            $remarks = '仕)&nbsp;' . h($row['備考_売上伝票']);
        } else {
            if ($row['備考_仕入伝票'] !== '') {
                $remarks = '企)&nbsp;' . h($row['備考_仕入伝票']);
            } else {
                $remarks = '&nbsp;';
            }
        }
        ?>
        <tr class="detail-item-row display-none">
            <td class="criteria-cell-label">備考</td>
            <td class="cell-criteria-field">
                <?= $remarks ?>
            </td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>
