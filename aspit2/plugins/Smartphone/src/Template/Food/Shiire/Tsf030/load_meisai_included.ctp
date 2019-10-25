<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「未検品一覧画面」のスマートフォン用load_meisai.ctp とload_meisai_for_append.ctp から include されるファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・include元と共通の変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var int           $key
 * @var array         $row
 * @var array         $settingList
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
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
<?php
$isShowKenpinCheckBox = ($row['買掛締ﾌﾗｸﾞ'] === '0' && $row['在庫締ﾌﾗｸﾞ'] === '0' && $row['伝票制御区分'] === '0');
?>
<table id="denpyoMeisaiTable_<?= $key ?>" class="denpyo-meisai-table criteria-table">
    <thead>
    <tr>
        <td class="criteria-cell-label" colspan="2">
            <div class="flexbox-space-between">
                <div class="denpyo-number-container flexbox-flex-start">
                    <div class="arrow-button arrow-right" data-key="<?= $key ?>"></div>
                    伝票番号：<?= h($row['伝票番号']) ?>
                </div>
                <div class="text-button action-goto-tsf050"
                     data-key="<?= $key ?>" data-number="<?= h($row['伝票番号']); ?>">
                    伝票表示
                </div>
            </div>
        </td>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td class="criteria-cell-label">検品指定</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?php if ($isShowKenpinCheckBox): ?>
                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                <?= $this->AspitFood->hidden('rowNumber_' . $key, ['val' => $row['明細表示行番号']]); ?>
                <span><?= $this->AspitFood->checkbox('checkFlag_' . $key,
                        ['class' => 'check', 'checked' => $row['検品ﾌﾗｸﾞ']]); ?></span>
                <?= $this->AspitFood->hidden('checkFlagDefault_' . $key, ['value' => $row['検品ﾌﾗｸﾞ']]); ?>
            <?php else: ?>
                <span class="click-question-icon image-button"><?= $this->AspitFood->questionIcon(['gray' => true]) ?></span>
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">発注差異</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['発注差異ﾌﾗｸﾞ'] === '1' ? '有' : ''); ?>
        </td>
    </tr>
    <?php if ($settingList['摘要区分']): ?>
        <tr>
            <td class="criteria-cell-label">摘要</td>
            <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
                <?= h($row['摘要設定'] > 0 ? '有' : ''); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">区分</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['伝票区分'] === '1' ? '返品' : ''); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">店舗名</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['店舗名']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">部門名</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['部門名']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">仕入先名</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['仕入先名']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">発注日</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?php $date = ($row['発注日'] !== '') ? date_create($row['発注日'])->format('m/d') : ''; ?>
            <span><?= h($date); ?></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">仕入日</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h(date_create($row['仕入日'])->format('m/d')); ?>
        </td>
    </tr>
    <?php if ($requestData['display_taxExcluded'] === '1'): ?>
        <tr>
            <td class="criteria-cell-label">仕入金額(税抜)</td>
            <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?> table-cell-right">
                <?= h($numberFormatFunc($row['発注金額_税抜'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
        <tr>
            <td class="criteria-cell-label">仕入金額(内税込)</td>
            <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?> table-cell-right">
                <?= h($numberFormatFunc($row['発注金額_内税込'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if ($requestData['display_taxIncluded'] === '1'): ?>
        <tr>
            <td class="criteria-cell-label">仕入金額(税込)</td>
            <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?> table-cell-right">
                <?= h($numberFormatFunc($row['発注金額_税込'])) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="detail-item-row display-none">
        <td class="criteria-cell-label">伝票起票</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['伝票起票']); ?>
        </td>
    </tr>
    <tr class="detail-item-row display-none">
        <td class="criteria-cell-label">配送ﾊﾟﾀｰﾝ名</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h($row['配送ﾊﾟﾀｰﾝ名']) ?>
        </td>
    </tr>
    <tr class="detail-item-row display-none">
        <td class="criteria-cell-label">仕入先伝票番号</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?= h(($row['発注日'] === '' && $row['仕入先伝票番号'] <> '0') ? $row['仕入先伝票番号'] : ''); ?>
        </td>
    </tr>
    <?php if ($settingList['備考区分']): ?>
        <tr class="detail-item-row display-none">
            <td class="criteria-cell-label">備考</td>
            <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
                <?= h($row['備考']) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr class="detail-item-row display-none">
        <td class="criteria-cell-label">伝票内容</td>
        <td class="cell-criteria-field <?= h($bgClassFunc($row)); ?>">
            <?php
            if ($row['在庫締ﾌﾗｸﾞ'] === '1') {
                $text = '在庫締済';
            } else if ($row['在庫締ﾌﾗｸﾞ'] === '2') {
                $text = '在庫期間対象外';
            } else if ($row['買掛締ﾌﾗｸﾞ'] === '1') {
                $text = '買掛締済';
            } else if ($row['伝票制御区分'] <> '0') {
                $text = '伝票制御設定により違算となるため';
            } else {
                $text = '';
            }
            ?>
            <?= h($text); ?>
        </td>
    </tr>
    </tbody>
</table>
