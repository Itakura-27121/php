<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <div class="guide-box-container flexbox-flex-start">
        <div>
            <div class="guide-box guide-box-never">&nbsp;</div>
            ：請求処理が未実行
        </div>
        <div>&nbsp;</div>
        <div>
            <div class="guide-box guide-box-confirmed">&nbsp;</div>
            ：確定済み
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="loadMeisai_allToggleOn" class="toggle-checkbox-button text-button">全件選択</div>
            <div id="loadMeisai_allToggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'loadMeisai_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'loadMeisai_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_'); ?>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'loadMeisai_'); ?>
            </div>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="published">発行</td>
                <td class="target-flag">処理</td>
                <td class="kigyo-code">企業コード</td>
                <td class="kigyo-name">企業名称</td>
                <td class="tenpo-count">店舗数</td>
                <td class="seikyu-sho-kubun">請求書区分</td>
                <td class="seikyu-sho-number">請求書番号</td>
                <td class="seikyu-sho-kingaku">請求書予定額</td>
                <td class="className">買掛締</td>
                <td class="remarks">備考</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $trClassList = [];
                $rowspan = 1;
                if ($row['分割']) {
                    $trClassList[] = 'row-split';
                    $rowspan = 2;
                }
                if ($row['請求書番号'] === '0') {
                    $trClassList[] = 'row-never';
                }
                if ($row['締区分']) {
                    $trClassList[] = 'row-confirmed';
                }
                $trClass = implode(' ', $trClassList);
                ?>
                <tr class="<?= $trClass ?>">
                    <td class="published" rowspan="<?= $rowspan ?>">
                        <?= $row['請求書発行'] ? '済' : '' ?>
                    </td>
                    <td class="target-flag" rowspan="<?= $rowspan ?>">
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?php if ($row['買掛締ﾌﾗｸﾞ'] && !$row['締区分']): ?>
                            <?= $this->AspitFood->checkbox('targetFlag_' . $key, ['class' => 'target-flag', 'checked' => $row['処理対象ﾌﾗｸﾞ']]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="kigyo-code" rowspan="<?= $rowspan ?>">
                        <?= h($row['請求先企業CD']); ?>
                    </td>
                    <td class="kigyo-name" rowspan="<?= $rowspan ?>">
                        <?= h($row['請求先企業名称']); ?>
                    </td>
                    <td class="tenpo-count" rowspan="<?= $rowspan ?>">
                        <?= h($row['店舗件数']); ?>
                    </td>
                    <td class="seikyu-sho-kubun">
                        <?= h($row['請求書区分名称']); ?>
                    </td>
                    <td class="seikyu-sho-number">
                        <?php if ($row['請求書番号'] > 0): ?>
                            <span class="link-text" data-row-number="<?= $row['行番号'] ?>">
                                <?= h($row['請求書番号']); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="seikyu-sho-kingaku">
                        <?php if ($row['請求書番号'] > 0): ?>
                            <span class="link-text" data-row-number="<?= $row['行番号'] ?>">
                                <?= number_format($row['請求額']); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="kaikake-shime" rowspan="<?= $rowspan ?>">
                        <?= $row['買掛締ﾌﾗｸﾞ'] ? '済' : '' ?>
                    </td>
                    <td class="remarks" rowspan="<?= $rowspan ?>">
                        仕入分消費税計算を伝票単位で行うことが出来ません。請求書単位で計算します。
                    </td>
                </tr>
                <?php if ($rowspan === 2): ?>
                    <?php
                    $row2 = $row['分割'];
                    ?>
                    <tr class="<?= $trClass ?>">
                        <td class="seikyu-sho-kubun">
                            <?= h($row2['請求書区分名称']); ?>
                        </td>
                        <td class="seikyu-sho-number">
                            <?php if ($row2['請求書番号'] > 0): ?>
                                <span class="link-text" data-row-number="<?= $row2['行番号'] ?>">
                                    <?= h($row2['請求書番号']); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="seikyu-sho-kingaku">
                            <?php if ($row2['請求書番号'] > 0): ?>
                                <span class="link-text" data-row-number="<?= $row2['行番号'] ?>">
                                    <?= number_format($row2['請求額']); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['targetFlag_'];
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
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="loadMeisai_bottom_allToggleOn" class="toggle-checkbox-button text-button">全件選択</div>
            <div id="loadMeisai_bottom_allToggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_bottom_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'loadMeisai_bottom_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'loadMeisai_bottom_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_bottom_'); ?>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'loadMeisai_bottom_'); ?>
            </div>
        </div>
    </div>
    <div class="guide-box-container flexbox-flex-start">
        <div>
            <div class="guide-box guide-box-never">&nbsp;</div>
            ：請求処理が未実行
        </div>
        <div>&nbsp;</div>
        <div>
            <div class="guide-box guide-box-confirmed">&nbsp;</div>
            ：確定済み
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

