<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「未検品一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $denpyoTotalData
 * @var PagingItem    $pagingData
 * @var array         $settingList
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";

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

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="totalKingakuArea">
        <?php if ($requestData['display_taxExcluded'] === '1'): ?>
            <span>合計金額（税抜）：<?= h(number_format($denpyoTotalData['伝票合計金額_税抜'])); ?></span>
        <?php endif; ?>
        <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
            <span>合計金額（内税込）：<?= h(number_format($denpyoTotalData['伝票合計金額_内税込'])); ?></span>
        <?php endif; ?>
        <?php if ($requestData['display_taxIncluded'] === '1'): ?>
            <span>合計金額（税込）：<?= h(number_format($denpyoTotalData['伝票合計金額_税込'])); ?></span>
        <?php endif; ?>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div id="toggle-checkbox-button-area" class="flexbox-flex-start">
            <?= $this->AspitPaginator->toggle_checkbox_on('', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('', 'loadMeisai_'); ?>
        </div>
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <td class="kubun-short">検品<br>指定</td>
                <td class="kubun-short">発注<br>差異</td>
                <td class="kubun">伝票起票</td>
                <?php if ($settingList['摘要区分']): ?>
                    <td class="text-short">摘要</td>
                <?php endif; ?>
                <td class="denpyo-no">伝票番号</td>
                <?php if ($requestData['display_taxExcluded'] === '1'): ?>
                    <td class="kingaku">仕入金額<br>(税抜)</td>
                <?php endif; ?>
                <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
                    <td class="kingaku">仕入金額<br>(内税込)</td>
                <?php endif; ?>
                <?php if ($requestData['display_taxIncluded'] === '1'): ?>
                    <td class="kingaku">仕入金額<br>(税込)</td>
                <?php endif; ?>
                <td class="kubun">区分</td>
                <td class="date">仕入日</td>
                <td class="name-long">店舗名</td>
                <td class="name-long">部門名</td>
                <td class="name">仕入先名</td>
                <td class="name">配送ﾊﾟﾀｰﾝ名</td>
                <td class="date">発注日</td>
                <td class="denpyo-no">仕入先<br/>伝票番号</td>
                <?php if ($settingList['備考区分']): ?>
                    <td class="text-long">備考</td>
                <?php endif; ?>
                <td class="text">伝票内容</td>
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
                                    ['class' => 'check', 'checked' => $row['検品ﾌﾗｸﾞ']]); ?></span>
                            <?= $this->AspitFood->hidden('checkFlagDefault_' . $key, ['value' => $row['検品ﾌﾗｸﾞ']]); ?>
                        <?php else: ?>
                            <span class="click-question-icon image-button"><?= $this->AspitFood->questionIcon(['gray' => true]) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h($row['発注差異ﾌﾗｸﾞ'] === '1' ? '有' : ''); ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h($row['伝票起票']); ?></span>
                    </td>
                    <?php if ($settingList['摘要区分']): ?>
                        <td class="table-cell-center">
                            <span><?= h($row['摘要設定'] > 0 ? '有' : ''); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-right">
                        <span class="link-text action-goto-tsf050"
                              data-number="<?= h($row['伝票番号']); ?>"><?= h($row['伝票番号']); ?></span>
                    </td>
                    <?php if ($requestData['display_taxExcluded'] === '1'): ?>
                        <td class="table-cell-right">
                            <span><?= h($numberFormatFunc($row['発注金額_税抜'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
                        <td class="table-cell-right">
                            <span><?= h($numberFormatFunc($row['発注金額_内税込'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <?php if ($requestData['display_taxIncluded'] === '1'): ?>
                        <td class="table-cell-right">
                            <span><?= h($numberFormatFunc($row['発注金額_税込'])); ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="table-cell-center">
                        <span><?= h($row['伝票区分'] === '1' ? '返品' : ''); ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h(date_create($row['仕入日'])->format('m/d')); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['店舗名']); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['部門名']); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['仕入先名']); ?></span>
                    </td>
                    <td>
                        <span><?= h($row['配送ﾊﾟﾀｰﾝ名']); ?></span>
                    </td>
                    <td class="table-cell-center">
                        <?php $date = ($row['発注日'] !== '') ? date_create($row['発注日'])->format('m/d') : ''; ?>
                        <span><?= h($date); ?></span>
                    </td>
                    <td class="table-cell-right">
                        <span><?= h(($row['発注日'] === '' && $row['仕入先伝票番号'] <> '0') ? $row['仕入先伝票番号'] : ''); ?></span>
                    </td>
                    <?php if ($settingList['備考区分']): ?>
                        <td>
                            <span><?= h($row['備考']); ?></span>
                        </td>
                    <?php endif; ?>
                    <td>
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
                        <span><?= h($text); ?></span>
                    </td>
                </tr>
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
        $prefixList = ['rowNumber_', 'checkFlag_', 'checkFlagDefault_'];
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
        <label class="meisai-cell-notShipped"></label><span> 受注側で未出荷（出荷確定処理がされていない）の伝票です</span>
    </div>

<?php endif; ?>
<?= $this->AspitFood->hidden('resultTotal', ['val' => $pagingData->total]); ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

