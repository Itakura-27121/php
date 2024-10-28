<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「売掛照合」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $meisaiFormData
 * @var bool          $isDisplayDeleteRelease
 * @var bool          $isDisplayConfirm
 * @var PagingItem    $pagingData
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
$deleteExpectedFood = $meisaiFormData['deleteExpectedFood'];
$toggleCheckboxTitlePrefix = ($deleteExpectedFood === ExistsFilter::EXISTS || $isDisplayConfirm) ? 'ページ内' : '';
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

function getTrClass(array $row): string
{
    $trClass = '';
    if (($row['売掛月度違いﾌﾗｸﾞ']) == 1) {
        $trClass = 'difference-urikakeGetsudo';
    }
    if (is_null($row['売上日'])) {
        $trClass = $trClass . ' mishukka';
    } elseif (is_null($row['精算仕入日'])) {
        $trClass = $trClass . ' mikenpin';
    }

    return $trClass;
}

?>

<?php if ($pagingData->total > 0): ?>
    <div class="color-sample-container flexbox-space-between">
        <div class="denpyo-cell-mishukka"></div>
        <span class="separator">：</span>
        <span class="denpyo-cell-detail">未出荷</span>
        <div class="denpyo-cell-mikenpin"></div>
        <span class="separator">：</span>
        <span class="denpyo-cell-detail">未検品</span>
        <span class="column">赤字</span>
        <span class="separator">：</span>
        <span class="detail">売掛月度違い</span>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', $isDisplayDeleteRelease ? 'ページ内' : ''); ?>
    </div>
    <?php /* TODO ▼▼▼ダミーべた書き中▼▼▼*/ ?>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="uriage-date">売上日</td>
                <td class="shukka-date">出荷日</td>
                <td class="kigyo-name">企業名</td>
                <td class="tenpo-code">店舗CD</td>
                <td class="tenpo-name">店舗名</td>
                <td class="denpyo-number">伝票番号</td>
                <?php if ($requestData['isChoai']): ?>
                    <td class=juchu-shiiresaki-name"">受注仕入先名</td>
                    <td class="juchu-eigyosho-name">受注営業所名</td>
                <?php endif; ?>
                <td class="shukka-taxExcluded">出荷税抜金額</td>
                <td class="shukka-taxOnly">出荷消費税</td>
                <td class="kaikake-taxExcluded">買掛税抜金額</td>
                <td class="kaikake-taxOnly">買掛消費税</td>
                <td class="difference-taxExcluded">差異税抜金額</td>
                <td class="difference-taxOnly">差異消費税</td>
                <td class="difference-total">差異金額累計</td>
                <td class="jisha-denpyo-number">自社伝票番号</td>
            </tr>
            </thead>
            <tbody>
            <?php $ruikei = 0;
            foreach ($pagingData->data as $key => $row): ?>
                <tr class='<?= getTrClass($row) ?>'>
                    <td class="uriage-date">
                        <span><?= h($row['売上日'] ?: $row['精算仕入日']) ?></span>
                    </td>
                    <td class="shukka-date">
                        <span><?= h($row['出荷日']) ?></span>
                    </td>
                    <td class="kigyo-name">
                        <span><?= h($row['企業略称']) ?></span>
                    </td>
                    <td class="tenpo-code">
                        <span><?= h($row['店舗CD']) ?></span>
                    </td>
                    <td class="tenpo-name">
                        <span><?= h($row['店舗名称']) ?></span>
                    </td>
                    <td class="denpyo-number">
                        <span class="link-text" data-row-number="<?= $row['行番号'] ?>"><?= h($row['企業伝票番号']) ?></span>
                    </td>
                    <?php if ($requestData['isChoai']): ?>
                        <td class="">
                            <span>test</span>
                        </td>
                        <td class="">
                            <span>test</span>
                        </td>
                    <?php endif; ?>
                    <td class="shukka-taxExcluded">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                        <?php else: ?>
                            <?= h($row['出荷税抜金額']) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="shukka-taxOnly">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                        <?php else: ?>
                            <?= h($row['出荷消費税']) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="kaikake-taxExcluded">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                        <?php else: ?>
                            <?= h($row['買掛税抜金額']) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="kaikake-taxOnly">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                        <?php else: ?>
                            <?= h($row['買掛消費税']) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="difference-taxExcluded">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                        <?php else: ?>
                            <?= h($row['差異税抜金額']) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="difference-taxOnly">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                        <?php else: ?>
                            <?= h($row['差異消費税']) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="difference-total">
                        <span>
                        <?php if ($row['店舗仕入単価設定区分'] and $requestData['kingakuDisplayKubun']): ?>
                            <?= h($ruikei) ?>
                        <?php else: ?>
                            <?= h($ruikei += ($row['差異税抜金額'] + $row['差異消費税'])) ?>
                        <?php endif; ?>
                        </span>
                    </td>
                    <td class="jisha-denpyo-number">
                        <span><?= h($row['仕入先企業伝票番号']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /* TODO ▲▲▲ダミーべた書き中▲▲▲*/ ?>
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
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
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
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

