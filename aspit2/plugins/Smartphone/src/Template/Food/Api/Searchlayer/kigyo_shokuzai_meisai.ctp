<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\NumberUtility;
use App\View\AspitFoodView;

/**
 * 「企業食材」検索レイヤ の明細部（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelper＆AspitPaginatorHelperをloadしているので。
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $currentSelected
 *
 * @version Rev 19.7.10  No.18_015 軽減税率対応(s-57) スマートフォン用新規追加 by 松尾
 * @version Rev 19.7.11  No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version Rev 19.8.19  No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
$isAddMode = false;
$addedShokuzaiCodeList = [];
$disabledShokuzaiCodeList = [];
if (array_key_exists('callback', $requestData)) {
    if ($requestData['callback']) {
        $isAddMode = true;
        $requestData += ['addedShokuzaiCodeList' => '', 'disabledShokuzaiCodeList' => ''];
        $addedShokuzaiCodeList = explode(',', $requestData['addedShokuzaiCodeList']);
        $disabledShokuzaiCodeList = explode(',', $requestData['disabledShokuzaiCodeList']);
    }
}

/**
 * 売価文字列の小数部２桁のフォーマット処理（カンマ区切りしない）。
 *
 * @param mixed $string 売価文字列
 * @return string フォーマット済み文字列
 */
$toData_Tanka = function ($string): string {
    $string = str_replace(",", "", "" . $string);
    if (is_numeric($string)) {
        return number_format((float)$string, 2, '.', '');
    } else {
        return $string;
    }
};

/**
 * VM_店舗仕入単価端数設定.端数処理区分 を 共通関数「calculateHasuByDigit()」用の端数処理方法に変換する処理。
 *
 * @param mixed $hasuShoriKubun VM_店舗仕入単価端数設定.端数処理区分
 * @return int 端数処理方法
 */
$convertHasuKubun = function ($hasuShoriKubun): int {
    switch ($hasuShoriKubun) {
        case '1':
            //端数処理方法・切捨て
            return NumberUtility::HASU_SHORI_METHOD_FLOOR;
        case '3':
            //端数処理方法・切上げ
            return NumberUtility::HASU_SHORI_METHOD_CEILING;
        default:
            //端数処理方法・四捨五入
            return NumberUtility::HASU_SHORI_METHOD_ROUND;
    }
};

/**
 * VM_店舗仕入単価端数設定.端数桁数 を 共通関数「calculateHasuByDigit()」用の端数桁数に変換する処理。
 *
 * @param mixed $hasuDigitKubun VM_店舗仕入単価端数設定.端数桁数
 * @return int 端数桁数
 */
$convertHasuDigit = function ($hasuDigitKubun): int {
    switch ($hasuDigitKubun) {
        case '2':
            //小数第1位まで有効
            return 1;
        case '3':
            //小数第2位まで有効
            return 2;
        default:
            //1の位まで有効
            return 0;
    }
};

?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchKigyoShokuzai_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchKigyoShokuzai_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchKigyoShokuzai_meisai_'); ?>
    </div>
    <table id="searchKigyoShokuzai_detailTable" class="search-layer-detail-table search-layer-detail-table-single">
        <thead>
        <?php if ($isAddMode): ?>
            <tr>
                <td colspan="2">食材名称【規格】</td>
                <td class="choice" rowspan="2">選択</td>
            </tr>
            <tr>
                <td>食材コード</td>
                <td class="state">状態</td>
            </tr>
        <?php else: ?>
            <tr>
                <td>食材コード</td>
                <td>食材名称【規格】</td>
            </tr>
        <?php endif; ?>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php if ($isAddMode): ?>
                <tr>
                    <td class="table-cell-left shokuzai-name-kikaku" colspan="2">
                        <?= h($row['企業食材名称'] . ($row['規格'] ? '【' . $row['規格'] . '】' : '')) ?>
                    </td>
                    <td class="table-cell-center" rowspan="2">
                        <div class="text-button base-color action-add-shokuzai <?= (in_array($row['食材ID'], $disabledShokuzaiCodeList) ? 'display-none' : ''); ?>"
                            data-shokuzai-id="<?= $row['食材ID']; ?>"
                            data-shokuzai-id-seq="<?= $row['食材ID枝番']; ?>"
                            data-kigyo-shokuzai-code="<?= $row['企業食材CD']; ?>"
                            data-kigyo-shokuzai-name="<?= $row['企業食材名称']; ?>"
                            data-gyosha-shokuzai-code="<?= $row['業者食材CD']; ?>"
                            data-kikaku="<?= $row['規格']; ?>"
                            data-use-end-date="<?= $row['取扱終了日']; ?>"
                            data-daibunrui-code="<?= $row['大分類CD']; ?>"
                            data-chubunrui-code="<?= $row['中分類CD']; ?>"
                            data-shiiresaki-code="<?= $row['仕入先CD']; ?>"

                            data-hanseihin-kubun="<?= $row['半製品区分']; ?>"
                            data-shokuchi-kubun="<?= $row['諸口区分']; ?>"
                            data-soubahin-kubun="<?= $row['相場品区分']; ?>"
                            data-tax-kubun="<?= $row['消費税区分']; ?>"
                            data-tax-kubun-for-switch="<?= $row['消費税区分_新旧判断用']; ?>"
                            data-tax-rate-kubun="<?= $row['消費税率区分']; ?>"

                            data-hacchu-irisu="<?= number_format($row['発注入数'], 3, '.', ''); ?>"
                            data-hacchu-unit="<?= $row['発注単位']; ?>"
                            data-hacchu-unit-name="<?= $row['発注単位名称']; ?>"
                            data-tanka-unit="<?= $row['単価単位']; ?>"
                            data-tanka-unit-name="<?= $row['単価単位名称']; ?>"

                            data-honbu-baika="<?= $toData_Tanka($row['本部売価']); ?>"
                            data-tenpo-baika="<?= $toData_Tanka($row['店舗売価']); ?>"

                            data-tenpo-tanka-flag="<?= $row['店舗単価適用ﾌﾗｸﾞ']; ?>"
                            data-use-vm-tanka="<?= $row['VM単価の使用判断']; ?>"
                            data-up-rate="<?= $row['UP率']; ?>"
                            data-up-kingaku="<?= $row['UP額']; ?>"
                            data-hasu-method="<?= $convertHasuKubun($row['端数処理区分']); ?>"
                            data-hasu-digit="<?= $convertHasuDigit($row['端数桁数']); ?>"

                            data-tenpo-baika-for-calculate="<?= $toData_Tanka($row['店舗売価_本部単価連動用']); ?>"
                            data-tenpo-tanka-kubun-for-calculate="<?= $row['店舗単価適用区分_本部単価連動用']; ?>">
                            追加
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="table-cell-left">
                        <?= h($row['企業食材CD']) ?>
                    </td>
                    <td class="table-cell-center">
                        <span id="searchKigyoShokuzai_state_<?= $key ?>"
                              class="state-added <?= (in_array($row['企業食材CD'], $addedShokuzaiCodeList) ? '' : 'display-none'); ?>">
                            追加済
                        </span>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($row['企業食材CD']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['record-value']); ?>">
                        <input type="hidden" class="record-text" value="<?= h($row['record-text']); ?>">
                    </td>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($row['企業食材名称'] . ($row['規格'] ? '【' . $row['規格'] . '】' : '')) ?></span>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($name != 'page' && $name != 'limit'): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->Form->end(); ?>
<?php endif; ?>
