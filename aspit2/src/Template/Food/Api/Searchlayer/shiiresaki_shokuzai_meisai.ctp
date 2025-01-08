<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\NumberUtility;
use App\View\AspitFoodView;

/**
 * 「仕入先食材」検索レイヤ の明細部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelper＆AspitPaginatorHelperをloadしているので。
 *                          ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $currentSelected
 *
 * @version  Rev 19.4.4   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 * @version  Rev 19.6.7   No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version  Rev 19.8.9   No.18_015 軽減税率対応(s-57) 取得可能項目追加 by 川村
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 帳合先項目追加 by 廣瀬
 * @version  Rev 24.11.13  V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 * @version  Rev 25.1.6   V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 川村
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
$isAddMode = false;
$addedShokuzaiIdList = [];
$disabledShokuzaiIdList = [];
if (array_key_exists('callback', $requestData)) {
    if ($requestData['callback']) {
        $isAddMode = true;
        $requestData += ['addedShokuzaiIdList' => '', 'disabledShokuzaiIdList' => ''];
        $addedShokuzaiIdList = explode(',', $requestData['addedShokuzaiIdList']);
        $disabledShokuzaiIdList = explode(',', $requestData['disabledShokuzaiIdList']);
    }
}

/**
 * 入数文字列の小数部３桁のフォーマット処理（カンマ区切りしない）。
 *
 * @param mixed $string 入数文字列
 * @return string フォーマット済み文字列
 */
$toData_Irisu = function ($string): string {
    $string = str_replace(",", "", "" . $string);
    if (is_numeric($string)) {
        return number_format((float)$string, 3, '.', '');
    } else {
        return $string;
    }
};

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
    <?= $this->Form->create(NULL, ['id' => 'searchShiiresakiShokuzai_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchShiiresakiShokuzai_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchShiiresakiShokuzai_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-single">
        <thead>
        <tr>
            <td>食材コード</td>
            <td>食材名称</td>
            <td>規格</td>
            <?php if ($isAddMode): ?>
                <td class="choice">選択</td>
                <td class="state">状態</td>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <?php if ($isAddMode): ?>
                    <td class="table-cell-left">
                        <?= h($row['業者食材CD']) ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['業者食材名称']) ?>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['規格']) ?>
                    </td>
                    <td class="table-cell-center">
                        <div
                            class="text-button base-color action-add-shokuzai <?= (in_array($row['食材ID'], $disabledShokuzaiIdList) ? 'display-none' : ''); ?>"
                            data-shokuzai-id="<?= $row['食材ID']; ?>"
                            data-kigyo-shokuzai-code="<?= $row['企業食材CD']; ?>"
                            data-gyosha-shokuzai-code="<?= $row['業者食材CD']; ?>"
                            data-gyosha-shokuzai-name="<?= $row['業者食材名称']; ?>"
                            data-kikaku="<?= $row['規格']; ?>"
                            data-use-start-date="<?= $row['取扱開始日']; ?>"
                            data-use-end-date="<?= $row['取扱終了日']; ?>"

                            data-hacchu-irisu="<?= $toData_Irisu($row['発注入数']); ?>"
                            data-hacchu-unit="<?= $row['発注単位']; ?>"
                            data-hacchu-unit-name="<?= $row['発注単位名称']; ?>"
                            data-tanka-unit="<?= $row['単価単位']; ?>"
                            data-tanka-unit-name="<?= $row['単価単位名称']; ?>"
                            data-decimal-hacchu="<?= $row['小数発注']; ?>"

                            data-soubahin-kubun="<?= $row['相場品区分']; ?>"
                            data-shokuchi-kubun="<?= $row['諸口区分']; ?>"
                            data-tax-kubun="<?= $row['消費税区分']; ?>"
                            data-tax-kubun-for-switch="<?= $row['消費税区分_新旧判断用']; ?>"
                            data-tax-rate-kubun="<?= $row['消費税率区分']; ?>"
                            data-denpyo-meisai-input-target-kubun="<?= $row['伝票明細入力対象区分']; ?>"

                            data-honbu-baika="<?= $toData_Tanka($row['本部売価']); ?>"
                            data-tenpo-baika="<?= $toData_Tanka($row['店舗売価']); ?>"

                            data-honbu-baika-old-kigyo="<?= $toData_Tanka($row['本部旧売価']); ?>"
                            data-honbu-baika-new-kigyo="<?= $toData_Tanka($row['本部新売価']); ?>"
                            data-honbu-baika-old-gyosha="<?= $toData_Tanka($row['業者本部旧売価']); ?>"
                            data-honbu-baika-new-gyosha="<?= $toData_Tanka($row['業者本部新売価']); ?>"
                            data-honbu-baika-old-kigyo-before="<?= $toData_Tanka($row['前回本部旧売価']); ?>"
                            data-honbu-baika-new-kigyo-before="<?= $toData_Tanka($row['前回本部新売価']); ?>"
                            data-honbu-baika-old-gyosha-before="<?= $toData_Tanka($row['業者前回本部旧売価']); ?>"
                            data-honbu-baika-new-gyosha-before="<?= $toData_Tanka($row['業者前回本部新売価']); ?>"

                            data-tenpo-tanka-kubun-old-kigyo="<?= $toData_Tanka($row['店舗旧単価適用区分']); ?>"
                            data-tenpo-tanka-kubun-new-kigyo="<?= $toData_Tanka($row['店舗新単価適用区分']); ?>"
                            data-tenpo-tanka-kubun-old-gyosha="<?= $toData_Tanka($row['業者店舗旧単価適用区分']); ?>"
                            data-tenpo-tanka-kubun-new-gyosha="<?= $toData_Tanka($row['業者店舗新単価適用区分']); ?>"

                            data-tenpo-baika-old-kigyo="<?= $toData_Tanka($row['元店舗旧売価']); ?>"
                            data-tenpo-baika-new-kigyo="<?= $toData_Tanka($row['元店舗新売価']); ?>"
                            data-tenpo-baika-old-gyosha="<?= $toData_Tanka($row['業者店舗旧売価']); ?>"
                            data-tenpo-baika-new-gyosha="<?= $toData_Tanka($row['業者店舗新売価']); ?>"
                            data-tenpo-baika-old-kigyo-before="<?= $toData_Tanka($row['前回店舗旧売価']); ?>"
                            data-tenpo-baika-new-kigyo-before="<?= $toData_Tanka($row['前回店舗新売価']); ?>"
                            data-tenpo-baika-old-gyosha-before="<?= $toData_Tanka($row['業者前回店舗旧売価']); ?>"
                            data-tenpo-baika-new-gyosha-before="<?= $toData_Tanka($row['業者前回店舗新売価']); ?>"

                            data-use-vm-tanka="<?= $row['VM単価の使用判断']; ?>"
                            data-up-rate="<?= $row['UP率']; ?>"
                            data-up-kingaku="<?= $row['UP額']; ?>"
                            data-hasu-method="<?= $convertHasuKubun($row['端数処理区分']); ?>"
                            data-hasu-digit="<?= $convertHasuDigit($row['端数桁数']); ?>"

                            data-tenpo-baika-for-calculate="<?= $toData_Tanka($row['店舗売価_本部単価連動用']); ?>"
                            data-tenpo-tanka-kubun-for-calculate="<?= $row['店舗単価適用区分_本部単価連動用']; ?>"

                            data-enabled-tenpo-tanka="<?= $row['店舗単価表示可否']; ?>"

                            data-kamoku-code="<?= $row['科目CD']; ?>"
                            data-kamoku-name="<?= $row['科目名称']; ?>"
                            data-state-id="searchShiiresakiShokuzai_state_<?= $key; ?>"

                            data-choai-saki-code="<?= $row['帳合先CD']; ?>"
                            data-choai-saki-name="<?= $row['帳合先名称']; ?>"
                        >
                            追加
                        </div>
                    </td>
                    <td class="table-cell-center">
                        <span id="searchShiiresakiShokuzai_state_<?= $key ?>"
                              class="state-added <?= (in_array($row['食材ID'], $addedShokuzaiIdList) ? '' : 'display-none'); ?>">
                            追加済
                        </span>
                    </td>
                <?php else: ?>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($row['業者食材CD']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['record-value']); ?>">
                        <input type="hidden" class="record-text" value="<?= h($row['record-text']); ?>">
                    </td>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($row['業者食材名称']) ?></span>
                    </td>
                    <td class="table-cell-left">
                        <?= h($row['規格']) ?>
                    </td>
                <?php endif; ?>
            </tr>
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
