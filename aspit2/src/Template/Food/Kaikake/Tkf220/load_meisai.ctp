<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「買掛締承認」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string        $newTaxRateStartDate
 * @var bool          $existMeisaiCheckboxAll
 * @var bool          $existMeisaiSelectCheck
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
 *          Rev 20.2.17   No.86 「請求書」「買掛承認」の画面仕様変更の件（s-1044）by 田中 瑞也
 */

/**
 * 日時のフォーマット
 *
 * @param mixed $val フォーマットしたい値
 * @return string フォーマット結果
 */
$dateTimeFormatFunc = function ($val): string {
    return is_null($val) || $val === '' ? '' : h(date_create($val)->format('m/d H:i'));
};

/**
 * 金額のフォーマット（空文字表示のケースを考慮）
 *
 * @param string $val   フォーマットしたい値
 * @param string $kubun 仮締状態区分
 * @return string フォーマット結果
 */
$numberFormatFunc = function ($val, $kubun): string {
    switch ($kubun) {
        case '1': // 仮締処理無し
        case '2': // 仮締未処理
            return '';
            break;
        case '3': // 承認済み
        default:
            if ($val <> null) {
                return number_format($val);
            } else {
                return '';
            }
    }
};
?>

<?php if ($pagingData->total > 0): ?>
    <div class="color-sample-container">
        <span><label class="bg-color-noTreated"></label>：&nbsp;&nbsp; 仮締め処理無し</span>
        <span><label class="bg-color-untreated"></label>：&nbsp;&nbsp; 仮締め未処理</span>
        <span><label class="bg-color-treated"></label>：&nbsp;&nbsp; 仮締め承認済</span>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', ' '); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td>選択</td>
                <td>企業名</td>
                <?php $isOldTaxRate = ($requestData['shimeNengetsu'] < substr($newTaxRateStartDate, 0, 7)); ?>
                <td><?= $isOldTaxRate ? '売掛外税<br>対象金額' : '売掛税抜金額'; ?></td>
                <td><?= $isOldTaxRate ? '売掛外税<br>消費税金額' : '売掛消費税金額'; ?></td>
                <td><?= $isOldTaxRate ? '買掛外税<br>対象金額' : '買掛税抜金額'; ?></td>
                <td><?= $isOldTaxRate ? '買掛外税<br>消費税金額' : '買掛消費税金額'; ?></td>
                <td><?= $isOldTaxRate ? '調整外税<br>消費税金額' : '調整消費税金額'; ?></td>
                <td><?= $isOldTaxRate ? '外税対象<br>差異金額' : '税抜金額差異金額'; ?></td>
                <td><?= $isOldTaxRate ? '外税消費税<br>差異金額' : '消費税差異金額'; ?></td>
                <td>仮締日時</td>
                <td>承認日時</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php switch ($row['仮締状態区分']) {
                    case '1': // 仮締処理無し
                        $backgroundColorClass = 'bg-color-noTreated';
                        break;
                    case '2': // 仮締未処理
                        $backgroundColorClass = 'bg-color-untreated';
                        break;
                    case '3': // 承認済み
                        $backgroundColorClass = 'bg-color-treated';
                        break;
                    default:
                        $backgroundColorClass = '';
                }; ?>
                <tr class="<?= $backgroundColorClass ?>">
                    <td class="table-cell-center">
                        <?php if ($row['選択区分'] === '3'): ?>
                            <?php // 空欄 ?>
                        <?php elseif ($row['選択区分'] === '2'): ?>
                            済
                        <?php else: ?>
                            <?= $this->AspitFood->checkbox('select_' . $key,
                                ['class' => 'check', 'value' => 1, 'checked' => ($row['選択ﾌﾗｸﾞ'] === '1') ? 'checked' : '']); ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('number_' . $key, ['val' => $row['行番号']]); ?>
                    </td>
                    <td class="table-cell-left"><?= h($row['企業名']) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['売掛税抜金額'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['売掛消費税'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['買掛税抜金額'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['買掛消費税'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['調整消費税金額'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['税抜金額差異'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-right"><?= h($numberFormatFunc($row['消費税差異'], $row['仮締状態区分'])) ?></td>
                    <td class="table-cell-center"><?= $dateTimeFormatFunc($row['仮締日時']) ?></td>
                    <td class="table-cell-center"><?= $dateTimeFormatFunc($row['承認日時']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="color-sample-container">
            <span><label class="bg-color-noTreated"></label>：&nbsp;&nbsp; 仮締め処理無し</span>
            <span><label class="bg-color-untreated"></label>：&nbsp;&nbsp; 仮締め未処理</span>
            <span><label class="bg-color-treated"></label>：&nbsp;&nbsp; 仮締め承認済</span>
        </div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="shimeNengetsu" value="<?= h($requestData['shimeNengetsu']) ?>"/>
    <input type="hidden" name="shonin" value="<?= h($requestData['shonin']) ?>"/>
    <input type="hidden" name="createDateTime" id="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('maxKey', ['val' => $key]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existMeisaiCheckboxAll" value="<?= h($existMeisaiCheckboxAll ? '1' : '0') ?>"/>
<input type="hidden" id="existMeisaiSelectCheck" value="<?= h($existMeisaiSelectCheck ? '1' : '0') ?>"/>
